<?php

namespace App\Http\Controllers;

use App\Http\Requests\IniciarSesionRequest;
use App\Http\Resources\UsuarioActualResource;
use App\Models\Usuario;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Inicio y cierre de sesión con Sanctum en modo SPA: la sesión viaja en la cookie
 * zereginapp-session, no en tokens. Solo hay sesión si la petición llega desde un origen de
 * SANCTUM_STATEFUL_DOMAINS (en Postman, hay que enviar la cabecera Origin).
 */
class SesionController extends Controller
{
    /**
     * POST /api/login (iniciarSesion). Comprueba primero las credenciales y después
     * la baja, para no revelar qué emails existen ni el estado de una cuenta sin su
     * contraseña.
     */
    public function iniciarSesion(IniciarSesionRequest $request): JsonResponse
    {
        /* El contrato usa "contrasena", pero Laravel espera la clave "password": es la que
        compara con el hash guardado en vez de buscarla como columna. */
        $credenciales = [
            'email' => $request->validated('email'),
            'password' => $request->validated('contrasena'),
        ];

        /** @var SessionGuard $guard */
        $guard = Auth::guard('web');

        /* validate() comprueba las credenciales sin abrir la sesión, para poder mirar la baja
        antes de entrar. El mensaje es el mismo si el email no existe o la contraseña falla. */
        if (! $guard->validate($credenciales)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        /* El usuario que validate() acaba de encontrar, sin repetir la consulta. */
        /** @var Usuario $usuario */
        $usuario = $guard->getLastAttempted();

        /* Solo se informa de que el usuario está dado de baja si la contraseña es correcta. */
        if (! $usuario->estaActivo()) {
            return response()->json([
                'message' => 'Tu cuenta está dada de baja. Contacta con la junta.',
                'codigo' => 'usuario_de_baja',
            ], Response::HTTP_FORBIDDEN);
        }

        /* Se abre la sesión con un id nuevo, para evitar la fijación de sesión. Si "recordar"
        es true, Laravel añade además la cookie persistente remember_web_* para mantener la
        sesión abierta tras cerrar el navegador. */
        $guard->login($usuario, $request->boolean('recordar'));
        $request->session()->regenerate();

        /* La categoría se carga porque el Resource la incluye en la respuesta. */
        return (new UsuarioActualResource($usuario->load('categoria')))->response();
    }

    /**
     * POST /api/logout (cerrarSesion). Responde 204 sin cuerpo.
     */
    public function cerrarSesion(Request $request): Response
    {
        /* Explícitamente el guard "web": el middleware auth:sanctum de esta ruta cambia el guard
        por defecto al de Sanctum, que no sabe cerrar sesiones. */
        Auth::guard('web')->logout();

        /* Se borran los datos de la sesión y se renueva el token CSRF, para que ni la cookie
        ni el token anteriores sirvan. */
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
