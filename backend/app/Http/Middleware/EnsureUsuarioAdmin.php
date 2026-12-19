<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restringe una ruta a los administradores (RF01.6).
 * Debe utilizarse después de auth:sanctum para que siempre haya un usuario autenticado
 * y después de 'activo' para asegurar que el usuario no esté dado de baja.
 */
class EnsureUsuarioAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        /* Se verifica si el usuario autenticado es un administrador. */
        if ($request->user()?->esAdmin() !== true) {
            return response()->json(
                ['message' => 'No tienes permiso para realizar esta acción.'],
                Response::HTTP_FORBIDDEN,
            );
        }

        return $next($request);
    }
}
