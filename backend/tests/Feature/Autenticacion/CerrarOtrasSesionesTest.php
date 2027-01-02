<?php

namespace Tests\Feature\Autenticacion;

use App\Models\Usuario;
use App\Services\Sesiones;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * Servicio Sesiones, cerrarOtras() y cerrarTodas(): qué sesiones cierra y el aviso cuando el
 * driver de sesión no es database.
 */
class CerrarOtrasSesionesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        /* El servicio solo actúa con el driver database; phpunit.xml fija array. */
        config(['session.driver' => 'database']);
    }

    public function test_cierra_las_sesiones_del_usuario_salvo_la_indicada(): void
    {
        $usuario = Usuario::factory()->create(['remember_token' => 'token-usuario']);
        $otro = Usuario::factory()->create(['remember_token' => 'token-otro']);
        $this->crearSesion('actual', $usuario);
        $this->crearSesion('movil', $usuario);
        $this->crearSesion('portatil', $usuario);
        $this->crearSesion('ajena', $otro);

        (new Sesiones)->cerrarOtras($usuario, 'actual');

        $this->assertDatabaseHas('sessions', ['id' => 'actual']);
        $this->assertDatabaseMissing('sessions', ['id' => 'movil']);
        $this->assertDatabaseMissing('sessions', ['id' => 'portatil']);
        $this->assertDatabaseHas('sessions', ['id' => 'ajena']);
        $this->assertNull($usuario->fresh()->remember_token);
        $this->assertSame('token-otro', $otro->fresh()->remember_token);
    }

    /**
     * Lo que hacen la baja (F3.4), la contraseña provisional (F3.5) y la recuperación por
     * email (F9.1).
     */
    public function test_cerrar_todas_no_deja_ninguna_del_usuario(): void
    {
        $usuario = Usuario::factory()->create(['remember_token' => 'token-usuario']);
        $otro = Usuario::factory()->create(['remember_token' => 'token-otro']);
        $this->crearSesion('actual', $usuario);
        $this->crearSesion('movil', $usuario);
        $this->crearSesion('ajena', $otro);

        (new Sesiones)->cerrarTodas($usuario);

        $this->assertDatabaseMissing('sessions', ['user_id' => $usuario->id]);
        $this->assertDatabaseHas('sessions', ['id' => 'ajena']);
        $this->assertNull($usuario->fresh()->remember_token);
        $this->assertSame('token-otro', $otro->fresh()->remember_token);
    }

    /**
     * Con otro driver no puede encontrar las sesiones, pero no debe fallar en silencio.
     */
    public function test_con_otro_driver_deja_un_aviso_y_no_borra_nada(): void
    {
        $usuario = Usuario::factory()->create();
        $this->crearSesion('movil', $usuario);
        config(['session.driver' => 'array']);
        Log::spy();

        (new Sesiones)->cerrarOtras($usuario, 'actual');

        Log::shouldHaveReceived('warning')->once();
        $this->assertDatabaseHas('sessions', ['id' => 'movil']);
    }

    /** Fila como las que escribe el driver database; el payload no importa aquí. */
    private function crearSesion(string $id, Usuario $usuario): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $usuario->id,
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);
    }
}
