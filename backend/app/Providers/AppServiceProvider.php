<?php

namespace App\Providers;

use Carbon\CarbonInterface;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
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
        /* Formato de todas las fechas de la API: ISO 8601 con el desfase de Madrid
        (2027-08-05T10:00:00+02:00 en verano, +01:00 en invierno). Se aplica al convertir a JSON
        cualquier fecha de Carbon, así que los resources las devuelven tal cual. Sin esto, Carbon
        las pasaría a UTC. Se cambia antes a la zona de la aplicación por si alguna fecha se creó
        en otra; toImmutable() evita modificar el objeto original. ConvencionesApi hace que
        toArray() de los modelos use también este formato. */
        Date::serializeUsing(fn (CarbonInterface $fecha) => $fecha->toImmutable()
            ->setTimezone(config('app.timezone'))
            ->toIso8601String());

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
