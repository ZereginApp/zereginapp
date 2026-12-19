<?php

namespace Tests\Feature\Autenticacion;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Middleware admin (RF01.6) y su orden con auth:sanctum y activo: sin sesión, 401; de baja,
 * 401; miembro, 403; administrador, acceso.
 */
class MiddlewareAdministradorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        /* Aún no hay rutas de administración reales: se registra una con la misma pila de
        middlewares que tendrán (el grupo "api" incluye el de Sanctum para la sesión). */
        Route::prefix('api')->middleware(['api', 'auth:sanctum', 'activo', 'admin'])
            ->get('/admin/prueba', fn () => response()->json(['ok' => true]));

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');
    }

    public function test_un_miembro_recibe_403(): void
    {
        $this->actingAs(Usuario::factory()->create())
            ->getJson('/api/admin/prueba')
            ->assertForbidden();
    }

    public function test_un_administrador_puede_acceder(): void
    {
        $this->actingAs(Usuario::factory()->administrador()->create())
            ->getJson('/api/admin/prueba')
            ->assertOk();
    }

    /**
     * Primero se comprueba la autenticación: sin sesión es 401, no 403.
     */
    public function test_sin_sesion_responde_401_y_no_403(): void
    {
        $this->getJson('/api/admin/prueba')->assertUnauthorized();
    }

    /**
     * activo va antes que admin: un administrador de baja pierde la sesión (401) en vez de
     * recibir un 403.
     */
    public function test_un_administrador_dado_de_baja_con_la_sesion_abierta_recibe_401(): void
    {
        $administrador = Usuario::factory()->administrador()->create();
        $this->actingAs($administrador)->getJson('/api/admin/prueba')->assertOk();

        $administrador->update(['fecha_baja' => now()]);

        $this->getJson('/api/admin/prueba')->assertUnauthorized();

        /* Guard "web": el de Sanctum guarda el usuario en memoria durante la prueba. */
        $this->assertGuest('web');
    }
}
