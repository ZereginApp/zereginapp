<?php

namespace App\Http\Controllers;

use App\Enums\CodigoOperacion;
use App\Enums\CodigoRegla;
use App\Enums\EstadoInscripcion;
use App\Enums\EstadoTarea;
use App\Enums\TipoAccion;
use App\Exceptions\AvisosPendientes;
use App\Exceptions\OperacionNoPermitida;
use App\Http\Requests\AnadirParticipanteRequest;
use App\Http\Requests\DarDeBajaParticipanteRequest;
use App\Http\Requests\MoverParticipanteRequest;
use App\Http\Resources\ParticipanteResource;
use App\Models\Inscripcion;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Services\Historial;
use App\Services\Inscripciones;
use App\Services\ReglasInscripcion;
use App\Support\Regla;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * Gestión de los participantes de una tarea por parte del administrador (CU10). Todas las rutas van
 * en el grupo admin.
 */
class ParticipanteController extends Controller
{
    /**
     * GET /api/admin/tareas/{tarea}/participantes (listarParticipantes). Los confirmados, por fecha
     * de inscripción, y la lista de espera, por posición. En cualquier estado de la tarea; en una
     * cancelada las dos listas están vacías, porque cancelarla cancela todas sus inscripciones.
     */
    public function listar(Tarea $tarea): JsonResponse
    {
        [$confirmados, $enEspera] = $tarea->inscripciones()
            ->comoParticipante()
            ->whereIn('estado', [EstadoInscripcion::Confirmada, EstadoInscripcion::EnEspera])
            ->orderBy('created_at')
            /* Desempata las del mismo segundo, para que el orden no cambie entre peticiones. */
            ->orderBy('id')
            ->get()
            ->partition(fn (Inscripcion $inscripcion) => $inscripcion->estado === EstadoInscripcion::Confirmada);

        return response()->json(['data' => [
            'confirmados' => ParticipanteResource::collection($confirmados->values()),
            'en_espera' => ParticipanteResource::collection($enEspera->sortBy('posicion_espera')->values()),
        ]]);
    }

    /**
     * POST /api/admin/tareas/{tarea}/participantes (anadirParticipante). Si el miembro incumple
     * reglas que se pueden saltar, responde 409 con los avisos y no guarda nada hasta que llega
     * confirmar: true. Sin plazas, queda en la lista de espera si la tarea la admite. Responde 201
     * también cuando reactiva una inscripción cancelada. Un administrador puede añadirse a sí mismo.
     */
    public function anadir(AnadirParticipanteRequest $request, Tarea $tarea, ReglasInscripcion $reglas, Inscripciones $inscripciones, Historial $historial): JsonResponse
    {
        /** @var Usuario $administrador */
        $administrador = $request->user();
        $miembroId = $request->validated('usuario_id');
        $motivo = $request->validated('motivo');
        $confirmar = $request->boolean('confirmar');

        $inscripcion = DB::transaction(function () use ($tarea, $administrador, $miembroId, $motivo, $confirmar, $reglas, $inscripciones, $historial) {
            /* Primero la fila del miembro y después la de la tarea, el mismo orden que cuando se
            inscribe él mismo. */
            $miembro = Usuario::query()->lockForUpdate()->findOrFail($miembroId);
            $tarea = Tarea::query()->lockForUpdate()->findOrFail($tarea->getKey());

            $this->comprobarReglas($tarea, $miembro, $confirmar, $reglas);

            $inscripcion = $inscripciones->inscribir($tarea, $miembro, $administrador);
            $historial->registrar($administrador, TipoAccion::Anadir, $motivo, [$miembro], $tarea);

            return $inscripcion;
        }, attempts: 3); /* Si MySQL la deshace por un interbloqueo, se repite. */

        return (new ParticipanteResource(Inscripcion::query()->comoParticipante()->findOrFail($inscripcion->getKey())))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * POST /api/admin/tareas/{tarea}/participantes/{usuario}/mover (moverParticipante). Cancela su
     * inscripción en la tarea, confirmada o en espera, y lo inscribe en la de destino con las mismas
     * reglas que al añadirlo. Si el destino está lleno y admite lista de espera, queda en espera,
     * aunque en el origen estuviera confirmado.
     */
    public function mover(MoverParticipanteRequest $request, Tarea $tarea, Usuario $usuario, ReglasInscripcion $reglas, Inscripciones $inscripciones, Historial $historial): ParticipanteResource
    {
        /** @var Usuario $administrador */
        $administrador = $request->user();
        $destinoId = (int) $request->validated('tarea_destino_id');
        $motivo = $request->validated('motivo');
        $confirmar = $request->boolean('confirmar');

        $movida = DB::transaction(function () use ($tarea, $usuario, $administrador, $destinoId, $motivo, $confirmar, $reglas, $inscripciones, $historial) {
            $miembro = Usuario::query()->lockForUpdate()->findOrFail($usuario->getKey());
            /* Después del miembro y siempre por id, para que dos movimientos cruzados no se esperen el
            uno al otro. */
            $tareas = Tarea::query()->orderBy('id')->lockForUpdate()->findOrFail([$tarea->getKey(), $destinoId])->keyBy('id');
            $origen = $tareas[$tarea->getKey()];
            $destino = $tareas[$destinoId];

            $inscripcion = $this->inscripcionActiva($origen, $miembro);

            /* Antes de comprobar el destino, para que la inscripción de origen ya no cuente como
            solapamiento. Si el destino se rechaza o hay avisos, la transacción deshace también la
            cancelación y la promoción. */
            $inscripciones->cancelar($inscripcion, $origen);

            $this->comprobarReglas($destino, $miembro, $confirmar, $reglas);

            $movida = $inscripciones->inscribir($destino, $miembro, $administrador);
            $historial->registrar($administrador, TipoAccion::Mover, $motivo, [$miembro], $origen, $destino);

            return $movida;
        }, attempts: 3);

        return new ParticipanteResource(Inscripcion::query()->comoParticipante()->findOrFail($movida->getKey()));
    }

    /**
     * POST /api/admin/tareas/{tarea}/participantes/{usuario}/baja (darDeBajaParticipante). Cancela su
     * inscripción, confirmada o en espera, aunque haya vencido el plazo de cancelación o la tarea ya
     * haya empezado. Si libera una plaza, promociona a la lista de espera en la misma transacción.
     */
    public function darDeBaja(DarDeBajaParticipanteRequest $request, Tarea $tarea, Usuario $usuario, Inscripciones $inscripciones, Historial $historial): ParticipanteResource
    {
        /** @var Usuario $administrador */
        $administrador = $request->user();
        $motivo = $request->validated('motivo');

        $cancelada = DB::transaction(function () use ($tarea, $usuario, $administrador, $motivo, $inscripciones, $historial) {
            /* Con las filas bloqueadas y en el orden de siempre, dos bajas a la vez no dejan dos
            entradas en el historial. */
            $miembro = Usuario::query()->lockForUpdate()->findOrFail($usuario->getKey());
            $tarea = Tarea::query()->lockForUpdate()->findOrFail($tarea->getKey());

            $inscripcion = $this->inscripcionActiva($tarea, $miembro);

            $inscripciones->cancelar($inscripcion, $tarea);
            $historial->registrar($administrador, TipoAccion::Baja, $motivo, [$miembro], $tarea);

            return $inscripcion;
        }, attempts: 3);

        return new ParticipanteResource(Inscripcion::query()->comoParticipante()->findOrFail($cancelada->getKey()));
    }

    /** La inscripción del miembro en la tarea, confirmada o en espera. Sin ella, no es participante. */
    private function inscripcionActiva(Tarea $tarea, Usuario $miembro): Inscripcion
    {
        return $miembro->inscripciones()
            ->whereBelongsTo($tarea)
            ->whereIn('estado', [EstadoInscripcion::Confirmada, EstadoInscripcion::EnEspera])
            ->first()
            ?? throw new OperacionNoPermitida(CodigoOperacion::NoEsParticipante, 'El miembro no está inscrito en la tarea.');
    }

    /**
     * Detiene la acción si la tarea no admite al miembro: si está cancelada, si él incumple una regla
     * que no se puede saltar, aunque llegue confirmar, o si incumple otras y no llega.
     */
    private function comprobarReglas(Tarea $tarea, Usuario $miembro, bool $confirmar, ReglasInscripcion $reglas): void
    {
        /* Antes que las reglas: para ellas es solo una tarea sin publicar, que sí se puede saltar. */
        if ($tarea->estado === EstadoTarea::Cancelada) {
            throw new OperacionNoPermitida(CodigoOperacion::TareaCancelada, 'Una tarea cancelada no admite participantes.');
        }

        $incumplidas = $reglas->incumplidas($tarea, $miembro);

        foreach ($incumplidas as $regla) {
            if ($regla->codigo->esConfirmable()) {
                continue;
            }

            /* Sin default: una regla nueva que no se pueda saltar da un error, en vez de pasarse por
            alto. */
            throw match ($regla->codigo) {
                CodigoRegla::YaInscrito => new OperacionNoPermitida(CodigoOperacion::YaEsParticipante, 'El miembro ya está inscrito en la tarea.'),
                CodigoRegla::UsuarioDeBaja => new OperacionNoPermitida(CodigoOperacion::MiembroDeBaja, 'El miembro está de baja. Reactívalo antes.'),
                CodigoRegla::SinPlazas => new OperacionNoPermitida(CodigoOperacion::CupoCompleto, 'No quedan plazas y la tarea no admite lista de espera. Amplía el cupo antes.'),
            };
        }

        if ($incumplidas !== [] && ! $confirmar) {
            throw new AvisosPendientes(
                /* Las reglas no dicen de quién son, porque también las usa el propio miembro. */
                array_map(fn (Regla $regla) => new Regla($regla->codigo, $regla->mensaje, $miembro->id), $incumplidas),
                'La acción incumple reglas de inscripción. Confírmala para continuar.',
            );
        }
    }
}
