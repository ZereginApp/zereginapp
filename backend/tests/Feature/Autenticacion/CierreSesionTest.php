<?php

namespace Tests\Feature\Autenticacion;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * POST /api/logout (cerrarSesion).
 */
class CierreSesionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');
    }

    public function test_cierra_la_sesion(): void
    {
        $usuario = Usuario::factory()->create();
        $this->postJson('/api/login', ['email' => $usuario->email, 'contrasena' => 'Demo2027!'])->assertOk();
        $this->assertAuthenticatedAs($usuario);

        $this->postJson('/api/logout')->assertNoContent();

        /* Se comprueba el guard "web", que es el que gestiona la sesión. auth:sanctum cambia el
        guard por defecto al de Sanctum, que guarda el usuario en memoria durante toda la prueba
        (en producción cada petición empieza de cero), así que assertGuest() a secas fallaría. */
        $this->assertGuest('web');
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->postJson('/api/logout')->assertUnauthorized();
    }
}
