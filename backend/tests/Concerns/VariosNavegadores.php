<?php

namespace Tests\Concerns;

use App\Models\Usuario;

/**
 * Simula varios navegadores con la sesión abierta en una misma prueba: cada uno inicia sesión
 * con /api/login y envía después su propia cookie. Necesita el driver de sesión database: con
 * el driver array, las sesiones no se distinguen por la cookie.
 */
trait VariosNavegadores
{
    /**
     * Inicia sesión desde un navegador nuevo y devuelve el id de su sesión. La contraseña por
     * defecto es la que asigna UsuarioFactory.
     */
    protected function iniciarSesion(Usuario $usuario, string $contrasena = 'Demo2027!'): string
    {
        $this->nuevaPeticion();

        /* Sin la cookie de la sesión anterior, para que cada login abra una sesión distinta. */
        $this->defaultCookies = [];

        $respuesta = $this->postJson('/api/login', ['email' => $usuario->email, 'contrasena' => $contrasena]);
        $respuesta->assertOk();

        return $respuesta->getCookie(config('session.cookie'))->getValue();
    }

    /** La siguiente petición envía la cookie de esa sesión, como el navegador que la abrió. */
    protected function conSesion(string $id): static
    {
        $this->nuevaPeticion();

        /* getJson(), putJson() y los demás solo envían cookies con withCredentials(). */
        return $this->withCredentials()->withCookie(config('session.cookie'), $id);
    }

    /**
     * En producción cada petición empieza de cero. En las pruebas, la aplicación conserva entre
     * peticiones el usuario de los guards y los datos del almacén de sesión: sin olvidarlos, la
     * petición se haría con el usuario de la anterior, o daría por autenticada una sesión ya
     * borrada.
     */
    protected function nuevaPeticion(): void
    {
        $this->app['auth']->forgetGuards();
        /* auth.driver es un singleton con el guard de la primera petición, y forgetGuards() no lo
        vacía. Con él, el driver database guardaría en user_id el usuario de esa petición en todas
        las sesiones, también en las de otros usuarios. */
        $this->app->forgetInstance('auth.driver');
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
    }
}
