<?php

namespace App\Http\Controllers;

use App\Enums\CodigoOperacion;
use App\Enums\CodigoRegla;
use App\Enums\EstadoInscripcion;
use App\Enums\EstadoTarea;
use App\Enums\TipoAccion;
use App\Exceptions\AvisosPendientes;
use App\Exceptions\OperacionNoPermitida;
use App\Http\Requests\CancelarTareaRequest;
use App\Http\Requests\CrearTareaRequest;
use App\Http\Requests\ListarTareasAdminRequest;
use App\Http\Requests\ModificarTareaRequest;
use App\Http\Resources\TareaDetalleResource;
use App\Http\Resources\TareaListadoAdminResource;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Services\Historial;
use App\Support\Regla;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Gestión de las tareas por parte del administrador (CU09). Todas las rutas van en el grupo
 * admin.
 */
class TareaController extends Controller
{
    /**
     * GET /api/admin/tareas (listarTareasAdmin). Las tareas de cualquier estado, por inicio y sin
     * paginar. SoftDeletes deja fuera las eliminadas.
     */
    public function listar(ListarTareasAdminRequest $request): AnonymousResourceCollection
    {
        $estado = $request->validated('estado');
        $dia = $request->validated('dia');
        $tipoTareaId = $request->validated('tipo_tarea_id');

        $tareas = Tarea::query()
            ->with($this->relacionesDeTarea())
            ->conOcupacion()
            ->when($estado !== null, fn (Builder $consulta) => $consulta->where('estado', $estado))
            ->when($tipoTareaId !== null, fn (Builder $consulta) => $consulta->where('tipo_tarea_id', $tipoTareaId))
            ->when($dia !== null, function (Builder $consulta) use ($dia) {
                /* El día entero en hora de Madrid, que es como se guardan las fechas. Un rango usa el
                índice de inicio; whereDate(), no. El "!" pone la hora a 00:00, y addDay() suma un día
                del calendario, no 24 horas: también vale para los cambios de hora. */
                $desde = Carbon::createFromFormat('!Y-m-d', $dia, config('app.timezone'));

                $consulta->where('inicio', '>=', $desde)->where('inicio', '<', $desde->copy()->addDay());
            })
            ->orderBy('inicio')
            /* Desempata las que empiezan a la vez, para que el orden no cambie entre peticiones. */
            ->orderBy('id')
            ->get();

        return TareaListadoAdminResource::collection($tareas);
    }

    /**
     * POST /api/admin/tareas (crearTarea). La tarea nace en borrador, con el administrador de la
     * sesión como creador. Responde 201: JsonResource lo pone solo cuando el modelo se acaba de
     * crear.
     */
    public function crear(CrearTareaRequest $request): TareaDetalleResource
    {
        /* La tarea y sus categorías, juntas o ninguna: sin la transacción, un fallo al guardar las
        categorías dejaría una tarea abierta a todas. */
        $tarea = DB::transaction(function () use ($request) {
            $tarea = Tarea::create([
                ...$request->safe()->except('categoria_ids'),
                /* Si no llega, el valor por defecto de la columna (false) estaría en la fila pero no
                en el modelo, y la respuesta lo devolvería como null. */
                'admite_lista_espera' => $request->validated('admite_lista_espera', false),
                'estado' => EstadoTarea::Borrador,
                'creador_id' => $request->user()->id,
                /* El responsable de tarea es una mejora. */
                'responsable_id' => null,
            ]);

            $tarea->categoriasPermitidas()->attach($request->validated('categoria_ids') ?? []);

            return $tarea;
        });

        return new TareaDetalleResource($this->cargarDetalle($tarea));
    }

    /**
     * GET /api/admin/tareas/{tarea} (obtenerTareaAdmin). Cualquier estado, también los
     * borradores. Route model binding excluye las tareas eliminadas (SoftDeletes), que dan 404.
     */
    public function mostrar(Tarea $tarea): TareaDetalleResource
    {
        return new TareaDetalleResource($this->cargarDetalle($tarea));
    }

    /**
     * PATCH /api/admin/tareas/{tarea} (modificarTarea). Si algún inscrito deja de cumplir los
     * requisitos, responde 409 con los avisos y no guarda nada hasta que llega confirmar: true.
     * Las inscripciones no cambian. No pide motivo ni queda en el historial.
     */
    public function modificar(ModificarTareaRequest $request, Tarea $tarea): TareaDetalleResource
    {
        $datos = $request->safe()->except(['categoria_ids', 'confirmar']);
        /* Si no se envía, las categorías no cambian; null equivale a la lista vacía, como al crear. */
        $cambiaCategorias = $request->has('categoria_ids');
        $nuevasCategorias = $request->validated('categoria_ids') ?? [];
        $confirmar = $request->boolean('confirmar');

        $modificada = DB::transaction(function () use ($tarea, $datos, $cambiaCategorias, $nuevasCategorias, $confirmar) {
            /* Con la fila bloqueada, nadie se inscribe ni cancela la tarea entre las comprobaciones y
            el guardado. */
            $tarea = Tarea::query()->lockForUpdate()->findOrFail($tarea->getKey());

            if ($tarea->estado === EstadoTarea::Cancelada) {
                throw new OperacionNoPermitida(CodigoOperacion::TareaCancelada, 'Una tarea cancelada no se puede modificar.');
            }

            $tarea->fill($datos);

            /* Antes que los avisos: el cupo no se puede saltar, tampoco con confirmar. */
            if ($tarea->isDirty('plazas_maximas')) {
                $confirmados = $tarea->inscripciones()->where('estado', EstadoInscripcion::Confirmada)->count();

                if ($tarea->plazas_maximas < $confirmados) {
                    throw new OperacionNoPermitida(
                        CodigoOperacion::CupoInferiorAConfirmados,
                        "Las plazas máximas no pueden ser menos que los inscritos confirmados ({$confirmados}).",
                    );
                }
            }

            $categorias = $tarea->categoriasPermitidas()->pluck('categorias.id')->all();
            $avisos = $this->avisosDeRequisitos($tarea, $categorias, $cambiaCategorias ? $nuevasCategorias : $categorias);

            if ($avisos !== [] && ! $confirmar) {
                throw new AvisosPendientes($avisos, 'El cambio deja a inscritos sin cumplir los requisitos de la tarea. Confírmalo para continuar.');
            }

            $tarea->save();

            if ($cambiaCategorias) {
                $tarea->categoriasPermitidas()->sync($nuevasCategorias);
            }

            /* Aquí se promoverá a la lista de espera si han aumentado las plazas máximas. */

            return $tarea;
        });

        return new TareaDetalleResource($this->cargarDetalle($modificada));
    }

    /**
     * POST /api/admin/tareas/{tarea}/publicar (publicarTarea). Solo un borrador que aún no ha
     * empezado. Se puede publicar con el plazo de inscripción vencido: los miembros la ven, y el
     * administrador todavía puede añadir participantes.
     */
    public function publicar(Tarea $tarea): TareaDetalleResource
    {
        $publicada = DB::transaction(function () use ($tarea) {
            $tarea = Tarea::query()->lockForUpdate()->findOrFail($tarea->getKey());

            if ($tarea->estado === EstadoTarea::Cancelada) {
                throw new OperacionNoPermitida(CodigoOperacion::TareaCancelada, 'Una tarea cancelada no se puede volver a publicar.');
            }

            if ($tarea->estado !== EstadoTarea::Borrador) {
                throw new OperacionNoPermitida(CodigoOperacion::TareaNoBorrador, 'La tarea ya está publicada.');
            }

            /* El mismo criterio que al crear: inicio debe ser posterior al momento actual. */
            if ($tarea->inicio->lessThanOrEqualTo(now())) {
                throw new OperacionNoPermitida(
                    CodigoOperacion::TareaPasada,
                    'El inicio de la tarea ya ha pasado. Cámbialo antes de publicarla.',
                );
            }

            $tarea->update(['estado' => EstadoTarea::Publicada]);

            return $tarea;
        });

        return new TareaDetalleResource($this->cargarDetalle($publicada));
    }

    /**
     * POST /api/admin/tareas/{tarea}/cancelar (cancelarTarea). Un borrador o una publicada,
     * también si ya ha empezado o terminado. Es definitivo: cancela sus inscripciones y lo
     * registra en el historial, todo en una transacción.
     */
    public function cancelar(CancelarTareaRequest $request, Tarea $tarea, Historial $historial): TareaDetalleResource
    {
        /** @var Usuario $administrador */
        $administrador = $request->user();
        $motivo = $request->validated('motivo');

        $cancelada = DB::transaction(function () use ($tarea, $administrador, $motivo, $historial) {
            /* Con la fila bloqueada, dos cancelaciones a la vez no dejan dos entradas en el
            historial. */
            $tarea = Tarea::query()->lockForUpdate()->findOrFail($tarea->getKey());

            if ($tarea->estado === EstadoTarea::Cancelada) {
                throw new OperacionNoPermitida(CodigoOperacion::TareaCancelada, 'La tarea ya está cancelada.');
            }

            $tarea->update(['estado' => EstadoTarea::Cancelada]);

            /* También se cancela la lista de espera, así que no hay nadie a quien promocionar. */
            $inscripciones = $tarea->inscripciones()
                ->whereIn('estado', [EstadoInscripcion::Confirmada, EstadoInscripcion::EnEspera])
                ->with('usuario')
                ->orderBy('id')
                ->get();

            foreach ($inscripciones as $inscripcion) {
                $inscripcion->cancelar();
            }

            /* Una sola entrada con todos los afectados; sin inscritos, se crea sin afectados. */
            $historial->registrar($administrador, TipoAccion::CancelarTarea, $motivo, $inscripciones->pluck('usuario'), $tarea);

            return $tarea;
        });

        return new TareaDetalleResource($this->cargarDetalle($cancelada));
    }

    /**
     * DELETE /api/admin/tareas/{tarea} (eliminarTarea). Responde 204 sin cuerpo. La eliminación es
     * lógica (SoftDeletes): conserva las inscripciones, las categorías y el historial. No pide
     * motivo ni queda en el historial.
     */
    public function eliminar(Tarea $tarea): Response
    {
        DB::transaction(function () use ($tarea) {
            /* Con la fila bloqueada, nadie la publica entre la comprobación y el borrado. */
            $tarea = Tarea::query()->lockForUpdate()->findOrFail($tarea->getKey());

            if ($tarea->estado === EstadoTarea::Publicada) {
                throw new OperacionNoPermitida(
                    CodigoOperacion::TareaPublicada,
                    'Una tarea publicada no se puede eliminar. Cancélala antes.',
                );
            }

            /* El administrador puede haber añadido participantes a un borrador. Cancelarlo antes hace
            que lo vean y que quede en el historial. Una tarea cancelada no tiene inscripciones
            activas, porque cancelarla las cancela todas. */
            if ($tarea->estado === EstadoTarea::Borrador && $tarea->inscripciones()->whereIn('estado', [EstadoInscripcion::Confirmada, EstadoInscripcion::EnEspera])->exists()) {
                throw new OperacionNoPermitida(
                    CodigoOperacion::TareaConParticipantes,
                    'El borrador tiene participantes, así que no se puede eliminar. Cancélalo antes.',
                );
            }

            $tarea->delete();
        });

        return response()->noContent();
    }

    /**
     * Un aviso por cada inscrito, confirmado o en espera, que cumplía un requisito y deja de
     * cumplirlo con el cambio. No avisa de lo que ya incumplía antes: si no, tras confirmarlo una
     * vez, el 409 volvería en cada modificación posterior.
     *
     * @param  Tarea  $tarea  Con los valores nuevos ya asignados, pero sin guardar.
     * @param  list<int>  $categoriasAntes
     * @param  list<int>  $categoriasDespues
     * @return list<Regla>
     */
    private function avisosDeRequisitos(Tarea $tarea, array $categoriasAntes, array $categoriasDespues): array
    {
        $antiguedadAntes = $tarea->getOriginal('antiguedad_minima') ?? 0;
        $antiguedadDespues = $tarea->antiguedad_minima ?? 0;
        /* Sin categorías, la tarea está abierta a todas. */
        $permitida = fn (Usuario $usuario, array $categorias) => $categorias === [] || in_array($usuario->categoria_id, $categorias);

        $inscripciones = $tarea->inscripciones()
            ->whereIn('estado', [EstadoInscripcion::Confirmada, EstadoInscripcion::EnEspera])
            ->with('usuario')
            ->orderBy('id')
            ->get();

        $avisos = [];
        foreach ($inscripciones as $inscripcion) {
            $usuario = $inscripcion->usuario;
            $pierde = array_keys(array_filter([
                'la antigüedad mínima' => $usuario->antiguedad() >= $antiguedadAntes && $usuario->antiguedad() < $antiguedadDespues,
                'la categoría' => $permitida($usuario, $categoriasAntes) && ! $permitida($usuario, $categoriasDespues),
            ]));

            if ($pierde !== []) {
                $avisos[] = new Regla(
                    CodigoRegla::InscritosSinRequisitos,
                    "{$usuario->nombre} {$usuario->apellidos} deja de cumplir ".implode(' y ', $pierde).'.',
                    $usuario->id,
                );
            }
        }

        return $avisos;
    }

    /**
     * Las relaciones y la ocupación que necesita TareaDetalleResource, en consultas fijas: no
     * depende de cuántas inscripciones o categorías tenga la tarea.
     */
    private function cargarDetalle(Tarea $tarea): Tarea
    {
        return $tarea->load($this->relacionesDeTarea())->cargarOcupacion();
    }

    /**
     * Las relaciones que usan los resources de tarea, las mismas en el listado y en el detalle.
     *
     * @return array<int|string, mixed>
     */
    private function relacionesDeTarea(): array
    {
        return [
            'tipoTarea',
            /* El mismo orden que GET /api/categorias. Los nombres son únicos: no hace falta
            desempatar. */
            'categoriasPermitidas' => fn ($categorias) => $categorias->orderBy('nombre'),
        ];
    }
}
