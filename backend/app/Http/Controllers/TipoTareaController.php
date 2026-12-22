<?php

namespace App\Http\Controllers;

use App\Http\Resources\TipoTareaResource;
use App\Models\TipoTarea;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Catálogo de tipos de tarea (barra, montaje...).
 */
class TipoTareaController extends Controller
{
    /**
     * GET /api/tipos-tarea (listarTiposTarea). Cualquier usuario con sesión: el frontend la usa
     * en filtros y formularios. Sin paginación, porque es una lista corta.
     */
    public function listar(): AnonymousResourceCollection
    {
        /* collection() aplica CategoriaResource a cada categoría y envuelve la lista en "data".
        Devuelve una AnonymousResourceCollection: una colección que Laravel crea sobre la marcha,
        sin una clase CategoriaCollection propia, porque la lista no necesita campos extra.
        Con get() no hay "links" ni "meta"; con paginate() los añadiría. */
        return TipoTareaResource::collection(TipoTarea::query()->orderBy('nombre')->get());
    }
}
