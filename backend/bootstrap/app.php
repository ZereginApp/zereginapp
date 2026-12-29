<?php

use App\Http\Middleware\EnsureUsuarioActivo;
use App\Http\Middleware\EnsureUsuarioAdmin;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        /* Sanctum en modo SPA: las peticiones del frontend usan la sesión y las cookies. */
        $middleware->statefulApi();

        /* En producción, Traefik y Nginx van delante: confía en sus cabeceras X-Forwarded-*
        para saber que la petición llegó por HTTPS y cuál es la IP real del cliente. */
        $middleware->trustProxies(at: '*');

        /* Sin sesión no se redirige a ninguna página de login (es una API y no existe la ruta
        "login"): el manejador de excepciones responde 401 en JSON. */
        $middleware->redirectGuestsTo(fn () => null);

        /* Se definen los alias de los middleware personalizados. */
        $middleware->alias([
            'activo' => EnsureUsuarioActivo::class,
            'admin' => EnsureUsuarioAdmin::class,
        ]);

        /* activo y admin, antes de SubstituteBindings, que busca el modelo de la ruta y va en el
        grupo "api". Sin esto, un miembro que pide un id inexistente recibiría 404 en vez de 403,
        y un administrador de baja, 404 en vez de 401. El orden queda: auth:sanctum, activo,
        admin y bindings. */
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: EnsureUsuarioAdmin::class);
        $middleware->prependToPriorityList(before: EnsureUsuarioAdmin::class, prepend: EnsureUsuarioActivo::class);

        /* TrimStrings quita los espacios del principio y del final de todos los campos de texto.
        Las contraseñas no se recortan, porque esos espacios forman parte de ellas. Laravel
        solo exceptúa los nombres en inglés (password...), así que se añaden los del contrato. */
        $middleware->trimStrings(except: [
            'contrasena',
            'contrasena_confirmation',
            'contrasena_actual',
            'contrasena_provisional',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        /* Mensajes en castellano para los errores de autenticación y de límite de intentos.
        Devolver null deja que Laravel gestione el resto de casos. */
        $exceptions->render(fn (AuthenticationException $e, Request $request) => $request->is('api/*')
            ? response()->json(['message' => 'No has iniciado sesión.'], 401)
            : null);

        /* getHeaders() conserva Retry-After: los segundos que faltan para poder reintentar. */
        $exceptions->render(fn (ThrottleRequestsException $e, Request $request) => $request->is('api/*')
            ? response()->json(['message' => 'Demasiados intentos. Espera un minuto.'], 429, $e->getHeaders())
            : null);

        /* Laravel convierte un modelo no encontrado (route model binding) en esta excepción, con
        un mensaje en inglés que revela la clase: "No query results for model [App\Models\...]". */
        $exceptions->render(fn (NotFoundHttpException $e, Request $request) => $request->is('api/*')
            ? response()->json(['message' => 'No se ha encontrado el recurso.'], 404)
            : null);
    })->create();
