<?php

namespace App\Http\Controllers;

use App\Enums\CodigoOperacion;
use App\Exceptions\OperacionNoPermitida;
use App\Http\Requests\CrearTipoTareaRequest;
use App\Http\Requests\ModificarTipoTareaRequest;
use App\Http\Resources\TipoTareaResource;
use App\Models\TipoTarea;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Catálogo de tipos de tarea (barra, montaje...). Las operaciones de escritura son de
 * administración.
 */
class TipoTareaController extends Controller
{
    /**
     * GET /api/tipos-tarea (listarTiposTarea). Cualquier usuario con sesión: el frontend la usa
     * en filtros y formularios. Sin paginación, porque es una lista corta.
     */
    public function listar(): AnonymousResourceCollection
    {
        /* collection() aplica TipoTareaResource a cada tipo y envuelve la lista en "data".
        Devuelve una AnonymousResourceCollection: una colección que Laravel crea sobre la marcha,
        sin una clase TipoTareaCollection propia, porque la lista no necesita campos extra.
        Con get() no hay "links" ni "meta"; con paginate() los añadiría. */
        return TipoTareaResource::collection(TipoTarea::query()->orderBy('nombre')->get());
    }

    /**
     * POST /api/admin/tipos-tarea (crearTipoTarea). Responde 201: el Resource lo detecta porque
     * el modelo se acaba de crear.
     */
    public function crear(CrearTipoTareaRequest $request): TipoTareaResource
    {
        return new TipoTareaResource(TipoTarea::create($request->validated()));
    }

    /**
     * PATCH /api/admin/tipos-tarea/{tipoTarea} (modificarTipoTarea).
     */
    public function modificar(ModificarTipoTareaRequest $request, TipoTarea $tipoTarea): TipoTareaResource
    {
        $tipoTarea->update($request->validated());

        return new TipoTareaResource($tipoTarea);
    }

    /**
     * DELETE /api/admin/tipos-tarea/{tipoTarea} (eliminarTipoTarea). Responde 204 sin cuerpo.
     */
    public function eliminar(TipoTarea $tipoTarea): Response
    {
        /* Se comprueba antes de borrar, aunque la clave RESTRICT lo impediría: la base de datos
        daría un 500 en vez del 422. withTrashed(): las tareas eliminadas siguen en la tabla y
        conservan su tipo. */
        if ($tipoTarea->tareas()->withTrashed()->exists()) {
            throw new OperacionNoPermitida(
                CodigoOperacion::TipoTareaEnUso,
                'No se puede eliminar el tipo de tarea: lo usa alguna tarea.',
            );
        }

        $tipoTarea->delete();

        return response()->noContent();
    }
}
