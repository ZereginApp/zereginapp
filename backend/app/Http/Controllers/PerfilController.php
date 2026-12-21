<?php

namespace App\Http\Controllers;

use App\Http\Resources\UsuarioActualResource;
use Illuminate\Http\Request;

/**
 * Perfil del usuario de la sesión: sus propios datos, sin indicar ningún id.
 * Todas las rutas van detrás de auth:sanctum y activo, así que siempre hay un usuario activo.
 */
class PerfilController extends Controller
{
    /**
     * GET /api/yo (obtenerUsuarioActual). Angular lo llama al arrancar para saber si hay
     * sesión y qué rol tiene el usuario.
     */
    public function mostrar(Request $request): UsuarioActualResource
    {
        /* La categoría se carga aquí porque el Resource la incluye en la respuesta. */
        return new UsuarioActualResource($request->user()->load('categoria'));
    }
}
