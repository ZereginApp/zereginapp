<?php

namespace App\Http\Controllers;

use App\Http\Resources\CategoriaResource;
use App\Models\Categoria;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Catálogo de categorías (blusa, neska...).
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
}
