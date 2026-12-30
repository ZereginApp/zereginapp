<?php

namespace App\Http\Controllers;

use App\Http\Requests\CrearTareaRequest;
use App\Http\Resources\TareaDetalleResource;
use App\Models\Tarea;
use Illuminate\Support\Facades\DB;

/**
 * Gestión de las tareas por parte del administrador (CU09). Todas las rutas van en el grupo
 * admin.
 */
class TareaController extends Controller
{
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
        return $tarea
            ->load([
                'tipoTarea',
                /* El mismo orden que GET /api/categorias. Los nombres son únicos: no hace falta
                desempatar. */
                'categoriasPermitidas' => fn ($categorias) => $categorias->orderBy('nombre'),
            ])
            ->cargarOcupacion();
    }
}
