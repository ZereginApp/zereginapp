<?php

namespace Tests\Feature\Autenticacion;

use Tests\TestCase;

/**
 * GET /sanctum/csrf-cookie (obtenerCookieCsrf), la ruta que registra Sanctum.
 *
 * La validación del token CSRF no se prueba: Laravel la desactiva al ejecutar las pruebas,
 * así que se comprueba a mano con el frontend.
 */
class CookieCsrfTest extends TestCase
{
    public function test_devuelve_la_cookie_xsrf_token(): void
    {
        $this->withHeader('Origin', 'http://localhost:4200')
            ->get('/sanctum/csrf-cookie')
            ->assertNoContent()
            ->assertCookie('XSRF-TOKEN');
    }
}
