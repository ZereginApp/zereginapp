<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cierra la sesión de un usuario dado de baja mientras la tenía abierta (RF01.5).
 * Debe utilizarse después de auth:sanctum para que siempre haya un usuario autenticado.
 */
class EnsureUsuarioActivo
{
    public function handle(Request $request, Closure $next): Response
    {
        /* El usuario se lee de la base de datos en cada petición, por lo que una baja
        reciente ya se ve aquí aunque la sesión siga abierta. */
        $usuario = $request->user();

        if ($usuario !== null && ! $usuario->estaActivo()) {
            /* Se cierra la sesión del usuario gestionada por el guard 'web'. */
            Auth::guard('web')->logout();

            /* Se protege de peticiones sin estado, ya que no hay sesión que invalidar. */
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            /* 401 y no 403: ya no hay sesión. Si vuelve a iniciarla, el login le responde
            403 con el código usuario_de_baja */
            throw new AuthenticationException;
        }

        return $next($request);
    }
}
