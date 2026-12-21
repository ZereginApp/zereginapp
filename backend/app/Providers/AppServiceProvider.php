<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        /* Limitador del inicio de sesión (ruta POST /api/login, middleware throttle:login):
        5 intentos por minuto para cada combinación de email e IP. Solo por IP bloquearía a toda
        una red; solo por email, cualquiera podría bloquear la cuenta de otro. Al superarlo,
        responde 429 con la cabecera Retry-After. */
        RateLimiter::for('login', function (Request $request) {
            /* Se obtiene el email para verificar que sea una cadena de texto. */
            $email = $request->input('email');

            /* Se pasa a minusculas para normalizarlo. */
            return Limit::perMinute(5)->by(Str::lower(is_string($email) ? $email : '').'|'.$request->ip());
        });

        /* Limitador del cambio de contraseña (PUT /api/yo/contrasena, middleware
        throttle:cambiar-contrasena): 8 intentos fallidos por minuto para cada usuario, para que
        una sesión robada no sirva para adivinar la contraseña actual. after() hace que solo
        cuenten las respuestas 422; el bloqueo se comprueba antes de llegar al controlador. La
        ruta va detrás de auth:sanctum, así que siempre hay usuario. */
        RateLimiter::for('cambiar-contrasena', function (Request $request) {
            return Limit::perMinute(8)
                ->by((string) $request->user()?->id)
                ->after(fn (Response $response) => $response->getStatusCode() === Response::HTTP_UNPROCESSABLE_ENTITY);
        });
    }
}
