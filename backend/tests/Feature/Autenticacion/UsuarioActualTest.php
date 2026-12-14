<?php

namespace Tests\Feature\Autenticacion;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * GET /api/yo (obtenerUsuarioActual) y el middleware activo.
 */
class UsuarioActualTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');
    }

    /**
     * El mensaje comprueba también que se aplica el render de AuthenticationException de
     * bootstrap/app.php (sin él, Laravel responde "Unauthenticated.").
     */
    public function test_sin_sesion_responde_401(): void
    {
        $this->getJson('/api/yo')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'No has iniciado sesión.');
    }

    /**
     * Sin Accept: application/json, Laravel intentaba redirigir a la ruta "login", que no
     * existe, y respondía 500. Lo evita redirectGuestsTo() en bootstrap/app.php.
     */
    public function test_sin_sesion_y_sin_cabecera_accept_responde_401_y_no_redirige(): void
    {
        $this->get('/api/yo')
            ->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('message', 'No has iniciado sesión.');
    }

    public function test_devuelve_el_usuario_de_la_sesion(): void
    {
        $usuario = Usuario::factory()->create();
        $this->postJson('/api/login', ['email' => $usuario->email, 'contrasena' => 'Demo2027!'])->assertOk();

        $this->getJson('/api/yo')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'id', 'nombre', 'apellidos', 'email', 'rol',
                    'categoria' => ['id', 'nombre'],
                    'anio_ingreso', 'antiguedad',
                ],
            ])
            ->assertJsonPath('data.id', $usuario->id)
            ->assertJsonPath('data.email', $usuario->email);
    }

    public function test_calcula_la_antiguedad_a_partir_del_anio_de_ingreso(): void
    {
        /* Se fija la fecha para que el resultado no dependa del año en que se ejecute la prueba. */
        $this->travelTo('2027-08-05 12:00:00');
        $usuario = Usuario::factory()->create(['anio_ingreso' => 2017]);

        $this->actingAs($usuario)
            ->getJson('/api/yo')
            ->assertOk()
            ->assertJsonPath('data.anio_ingreso', 2017)
            ->assertJsonPath('data.antiguedad', 10);
    }

    /**
     * RF01.5: un administrador le da de baja mientras tiene la sesión abierta. En su siguiente
     * petición, el middleware activo cierra la sesión y responde 401.
     */
    public function test_cierra_la_sesion_de_un_usuario_dado_de_baja_mientras_la_tenia_abierta(): void
    {
        $usuario = Usuario::factory()->create();
        $this->actingAs($usuario)->getJson('/api/yo')->assertOk();

        /* Se actualiza el mismo objeto que usa actingAs(), así el guard ve la baja. */
        $usuario->update(['fecha_baja' => now()]);

        $this->getJson('/api/yo')->assertUnauthorized();

        /* Guard "web": el de Sanctum guarda el usuario en memoria durante la prueba. */
        $this->assertGuest('web');
    }
}
