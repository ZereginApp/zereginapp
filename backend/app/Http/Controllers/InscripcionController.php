<?php

namespace App\Http\Controllers;

use App\Enums\CodigoRegla;
use App\Enums\EstadoInscripcion;
use App\Exceptions\ReglasIncumplidas;
use App\Http\Requests\ListarMisInscripcionesRequest;
use App\Http\Resources\InscripcionPropiaResource;
use App\Models\Inscripcion;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Services\Inscripciones;
use App\Services\ReglasInscripcion;
use App\Support\Regla;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * Las inscripciones del propio usuario (CU04, CU05, CU06). Un administrador se inscribe aquí con las
 * mismas reglas que cualquier miembro.
 */
class InscripcionController extends Controller
{
    /**
     * GET /api/yo/inscripciones (listarMisInscripciones). Las del usuario en cualquier estado, por
     * inicio de la tarea y sin paginar. Solo las de las tareas que puede ver en el catálogo: si un
     * administrador lo ha añadido a un borrador, no sale hasta que se publique.
     */
    public function listar(ListarMisInscripcionesRequest $request): AnonymousResourceCollection
    {
        /** @var Usuario $usuario */
        $usuario = $request->user();
        $estado = $request->validated('estado');
        /* futuras=false no filtra: no significa "solo las pasadas". */
        $soloFuturas = $request->boolean('futuras');

        $inscripciones = Inscripcion::query()
            ->propiasDe($usuario)
            ->whereHas('tarea', fn (Builder $tarea) => $tarea
                ->visiblesPara($usuario)
                ->when($soloFuturas, fn (Builder $futuras) => $futuras->where('inicio', '>', now())))
            ->when($estado !== null, fn (Builder $consulta) => $consulta->where('estado', $estado))
            ->orderBy(Tarea::query()->select('inicio')->whereColumn('tareas.id', 'inscripciones.tarea_id'))
            /* El mismo desempate que en el catálogo. */
            ->orderBy('tarea_id')
            ->get();

        return InscripcionPropiaResource::collection($inscripciones);
    }

    /**
     * POST /api/tareas/{tarea}/inscripcion (inscribirseEnTarea). Confirmada o, si no quedan plazas,
     * en la lista de espera. Responde 201 también cuando reactiva una inscripción cancelada, y 422
     * con todos los motivos si incumple alguna regla.
     */
    public function inscribirse(Request $request, string $tarea, ReglasInscripcion $reglas, Inscripciones $inscripciones): JsonResponse
    {
        /** @var Usuario $usuario */
        $usuario = $request->user();

        /* El mismo 404 que en el detalle. Va antes de la transacción: en MySQL, la primera lectura
        sin bloqueo fija lo que verán las siguientes, y el recuento de plazas podría ser antiguo. */
        $visible = Tarea::query()->visiblesPara($usuario)->findOrFail($tarea);

        $inscripcion = DB::transaction(function () use ($visible, $usuario, $reglas, $inscripciones) {
            /* Primero la fila del miembro y después la de la tarea. La del miembro impide que se
            confirme a la vez en dos tareas que se solapan, o mientras le dan de baja; la de la
            tarea, que dos miembros ocupen la misma plaza. */
            $miembro = Usuario::query()->lockForUpdate()->findOrFail($usuario->getKey());
            $tarea = Tarea::query()->lockForUpdate()->findOrFail($visible->getKey());

            $incumplidas = $reglas->incumplidas($tarea, $miembro);

            if ($incumplidas !== []) {
                throw new ReglasIncumplidas($incumplidas, 'No puedes inscribirte en esta tarea.');
            }

            return $inscripciones->inscribir($tarea, $miembro);
        }, attempts: 3); /* Si MySQL la deshace por un interbloqueo, se repite. */

        return (new InscripcionPropiaResource(Inscripcion::query()->propiasDe($usuario)->findOrFail($inscripcion->getKey())))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * DELETE /api/tareas/{tarea}/inscripcion (cancelarMiInscripcion). Confirmada o en espera, hasta el
     * límite de cancelación. Si libera una plaza, promociona a la lista de espera en la misma
     * transacción.
     */
    public function cancelar(Request $request, string $tarea, Inscripciones $inscripciones): InscripcionPropiaResource
    {
        /** @var Usuario $usuario */
        $usuario = $request->user();

        /* Fuera de la transacción y con el mismo orden de bloqueos que al inscribirse. */
        $visible = Tarea::query()->visiblesPara($usuario)->findOrFail($tarea);

        $cancelada = DB::transaction(function () use ($visible, $usuario, $inscripciones) {
            $miembro = Usuario::query()->lockForUpdate()->findOrFail($usuario->getKey());
            $tarea = Tarea::query()->lockForUpdate()->findOrFail($visible->getKey());

            $inscripcion = $miembro->inscripciones()
                ->whereBelongsTo($tarea)
                ->whereIn('estado', [EstadoInscripcion::Confirmada, EstadoInscripcion::EnEspera])
                ->first();

            if ($inscripcion === null) {
                throw $this->noPuedeCancelar(CodigoRegla::NoInscrito, 'No hay una inscripción activa en la tarea.');
            }

            /* La misma regla que puede_cancelar en la respuesta, con la tarea ya bloqueada. */
            if (! $inscripcion->setRelation('tarea', $tarea)->puedeCancelarse()) {
                throw $this->noPuedeCancelar(CodigoRegla::FueraDePlazoCancelacion, 'Ha vencido el plazo de cancelación. Contacta con la junta.');
            }

            $inscripciones->cancelar($inscripcion, $tarea);

            return $inscripcion;
        }, attempts: 3);

        return new InscripcionPropiaResource(Inscripcion::query()->propiasDe($usuario)->findOrFail($cancelada->getKey()));
    }

    private function noPuedeCancelar(CodigoRegla $codigo, string $mensaje): ReglasIncumplidas
    {
        return new ReglasIncumplidas([new Regla($codigo, $mensaje)], 'No puedes cancelar la inscripción en esta tarea.');
    }
}
