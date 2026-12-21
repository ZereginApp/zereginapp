<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
    }
}
