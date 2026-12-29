<?php

namespace App\Http\Controllers;

use App\Enums\CodigoOperacion;
use App\Exceptions\OperacionNoPermitida;
use App\Http\Requests\CrearCategoriaRequest;
use App\Http\Requests\ModificarCategoriaRequest;
use App\Http\Resources\CategoriaResource;
use App\Models\Categoria;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * Catálogo de categorías (blusa, neska...). Las operaciones de escritura son de administración.
 */
class CategoriaController extends Controller
{
    /**
     * GET /api/categorias (listarCategorias). Cualquier usuario con sesión: el frontend la usa
     * en filtros y formularios. Sin paginación, porque es una lista corta.
     */
    public function listar(): AnonymousResourceCollection
    {
        /* collection() aplica CategoriaResource a cada categoría y envuelve la lista en "data".
        Devuelve una AnonymousResourceCollection: una colección que Laravel crea sobre la marcha,
        sin una clase CategoriaCollection propia, porque la lista no necesita campos extra.
        Con get() no hay "links" ni "meta"; con paginate() los añadiría. */
        return CategoriaResource::collection(Categoria::query()->orderBy('nombre')->get());
    }

    /**
     * POST /api/admin/categorias (crearCategoria). Responde 201: el Resource lo detecta porque
     * el modelo se acaba de crear.
     */
    public function crear(CrearCategoriaRequest $request): CategoriaResource
    {
        return new CategoriaResource(Categoria::create($request->validated()));
    }

    /**
     * PATCH /api/admin/categorias/{categoria} (modificarCategoria).
     */
    public function modificar(ModificarCategoriaRequest $request, Categoria $categoria): CategoriaResource
    {
        $categoria->update($request->validated());

        return new CategoriaResource($categoria);
    }

    /**
     * DELETE /api/admin/categorias/{categoria} (eliminarCategoria). Responde 204 sin cuerpo.
     */
    public function eliminar(Categoria $categoria): Response
    {
        /* Se comprueba antes de borrar, aunque las claves RESTRICT lo impedirían: la base de
        datos daría un 500 en vez del 422. Cuentan los miembros de baja (siguen en la tabla) y
        las tareas eliminadas: se consulta categoria_tarea directamente, porque la relación con
        Tarea excluye las eliminadas, y sus filas siguen bloqueando el borrado. */
        $enUso = $categoria->usuarios()->exists()
            || DB::table('categoria_tarea')->where('categoria_id', $categoria->id)->exists();

        if ($enUso) {
            throw new OperacionNoPermitida(
                CodigoOperacion::CategoriaEnUso,
                'No se puede eliminar la categoría: la usa algún miembro o alguna tarea.',
            );
        }

        $categoria->delete();

        return response()->noContent();
    }
}
