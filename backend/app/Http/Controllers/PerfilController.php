<?php

namespace App\Http\Controllers;

use App\Http\Requests\ModificarMiPerfilRequest;
use App\Http\Resources\UsuarioActualResource;
use App\Models\Usuario;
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

    /**
     * PATCH /api/yo (modificarMiPerfil). Solo nombre, apellidos y email (RF02.8).
     */
    public function modificar(ModificarMiPerfilRequest $request): UsuarioActualResource
    {
        /** @var Usuario $usuario */
        $usuario = $request->user();

        /* validated() solo contiene los campos con regla que se han enviado: rol, categoría,
        año de ingreso o fecha de baja no llegan aquí aunque estén en $fillable. */
        $usuario->update($request->validated());

        return new UsuarioActualResource($usuario->load('categoria'));
    }


}
