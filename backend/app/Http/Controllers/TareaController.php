<?php

namespace App\Http\Controllers;

use App\Http\Requests\CrearTareaRequest;
use App\Http\Requests\ListarTareasAdminRequest;
use App\Http\Resources\TareaDetalleResource;
use App\Http\Resources\TareaListadoAdminResource;
use App\Models\Tarea;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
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
                'estado' => 'borrador',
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
