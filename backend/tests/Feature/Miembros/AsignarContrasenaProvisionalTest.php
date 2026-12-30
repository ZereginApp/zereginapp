<?php

namespace Tests\Feature\Miembros;

use App\Models\Usuario;
use App\Services\Sesiones;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Concerns\VariosNavegadores;
use Tests\TestCase;

/**
 * PUT /api/admin/usuarios/{usuario}/contrasena-provisional (asignarContrasenaProvisional):
 * contraseña nueva, cierre de sesiones, validación, miembros de baja, uno mismo y acceso.
 */
class AsignarContrasenaProvisionalTest extends TestCase
{
    use RefreshDatabase, VariosNavegadores;

    /** Contraseña que asigna UsuarioFactory a todos los usuarios. */
    private const CONTRASENA = 'Demo2027!';

    private const PROVISIONAL = 'Provisional27';

    private Usuario $administrador;

    private Usuario $miembro;

    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');

        $this->administrador = Usuario::factory()->administrador()->create();
        $this->miembro = Usuario::factory()->create();
    }

    public function test_responde_204_y_guarda_la_contrasena_cifrada(): void
    {
        $this->asignar($this->miembro)->assertNoContent();

        $guardada = $this->miembro->fresh()->password;
        $this->assertNotSame(self::PROVISIONAL, $guardada);
        $this->assertTrue(Hash::check(self::PROVISIONAL, $guardada));
    }

    public function test_la_anterior_deja_de_servir_y_la_nueva_funciona(): void
    {
        $this->asignar($this->miembro)->assertNoContent();

        $this->postJson('/api/login', ['email' => $this->miembro->email, 'contrasena' => self::CONTRASENA])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
        /* iniciarSesion() comprueba que responde 200. */
        $this->iniciarSesion($this->miembro, self::PROVISIONAL);
    }

    /** El miembro tenía la sesión abierta en dos navegadores; el administrador conserva la suya. */
    public function test_cierra_todas_las_sesiones_del_miembro(): void
    {
        /* Con el driver array, las sesiones no se guardan entre peticiones ni se distinguen
        por la cookie. */
        config(['session.driver' => 'database']);
        $movil = $this->iniciarSesion($this->miembro);
        $portatil = $this->iniciarSesion($this->miembro);
        $sesionAdministrador = $this->iniciarSesion($this->administrador);

        $this->conSesion($sesionAdministrador)
            ->putJson("/api/admin/usuarios/{$this->miembro->id}/contrasena-provisional", ['contrasena_provisional' => self::PROVISIONAL])
            ->assertNoContent();

        $this->assertDatabaseMissing('sessions', ['user_id' => $this->miembro->id]);
        $this->conSesion($movil)->getJson('/api/yo')->assertUnauthorized();
        $this->conSesion($portatil)->getJson('/api/yo')->assertUnauthorized();
        $this->conSesion($sesionAdministrador)->getJson('/api/admin/usuarios')->assertOk();
    }

    /** contrasena_provisional está en el except de TrimStrings: sus espacios forman parte de ella. */
    public function test_no_recorta_los_espacios(): void
    {
        $this->actingAs($this->administrador)
            ->putJson("/api/admin/usuarios/{$this->miembro->id}/contrasena-provisional", ['contrasena_provisional' => ' Provisional 27 '])
            ->assertNoContent();

        $this->assertTrue(Hash::check(' Provisional 27 ', $this->miembro->fresh()->password));
    }

    #[DataProvider('contrasenasNoValidas')]
    public function test_valida_la_contrasena(mixed $contrasena): void
    {
        $datos = $contrasena === 'ausente' ? [] : ['contrasena_provisional' => $contrasena];

        $this->actingAs($this->administrador)
            ->putJson("/api/admin/usuarios/{$this->miembro->id}/contrasena-provisional", $datos)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['contrasena_provisional']);

        $this->assertTrue(Hash::check(self::CONTRASENA, $this->miembro->fresh()->password));
    }

    /** @return array<string, array{mixed}> */
    public static function contrasenasNoValidas(): array
    {
        return [
            'ausente' => ['ausente'],
            'de 7 caracteres' => ['1234567'],
            'null' => [null],
            'no es texto' => [['Provisional27']],
        ];
    }

    /** Se admite para poder reactivarlo y darle la contraseña a la vez, pero no le da acceso. */
    public function test_a_un_miembro_de_baja_se_le_asigna_pero_sigue_sin_acceso(): void
    {
        $deBaja = Usuario::factory()->deBaja()->create();

        $this->asignar($deBaja)->assertNoContent();

        $this->assertTrue(Hash::check(self::PROVISIONAL, $deBaja->fresh()->password));
        $this->postJson('/api/login', ['email' => $deBaja->email, 'contrasena' => self::PROVISIONAL])
            ->assertForbidden()
            ->assertJsonPath('codigo', 'usuario_de_baja');
    }

    /** Sin pedir la actual, una sesión robada serviría para quedarse con la cuenta. */
    public function test_un_administrador_no_puede_asignarse_una_a_si_mismo(): void
    {
        $this->asignar($this->administrador)
            ->assertUnprocessable()
            ->assertExactJson([
                'message' => 'No puedes asignarte una contraseña provisional. Cambia la tuya desde tu perfil.',
                'codigo' => 'accion_sobre_uno_mismo',
            ]);

        $this->assertTrue(Hash::check(self::CONTRASENA, $this->administrador->fresh()->password));
    }

    /** Si no se pueden cerrar las sesiones, la contraseña anterior sigue siendo la buena. */
    public function test_si_algo_falla_no_cambia_la_contrasena(): void
    {
        $this->mock(Sesiones::class, fn (MockInterface $sesiones) => $sesiones
            ->shouldReceive('cerrarTodas')
            ->andThrow(new RuntimeException('Fallo simulado de las sesiones.')));

        $this->asignar($this->miembro)->assertInternalServerError();

        $this->assertTrue(Hash::check(self::CONTRASENA, $this->miembro->fresh()->password));
    }

    public function test_un_id_que_no_existe_responde_404(): void
    {
        $this->actingAs($this->administrador)
            ->putJson('/api/admin/usuarios/9999/contrasena-provisional', ['contrasena_provisional' => self::PROVISIONAL])
            ->assertNotFound()
            ->assertExactJson(['message' => 'No se ha encontrado el recurso.']);
    }

    public function test_un_miembro_recibe_403_y_no_cambia_nada(): void
    {
        $otro = Usuario::factory()->create();

        $this->actingAs($this->miembro)
            ->putJson("/api/admin/usuarios/{$otro->id}/contrasena-provisional", ['contrasena_provisional' => self::PROVISIONAL])
            ->assertForbidden();

        $this->assertTrue(Hash::check(self::CONTRASENA, $otro->fresh()->password));
    }

    /** El rol se comprueba antes de buscar el miembro: no revela qué ids existen. */
    public function test_un_miembro_recibe_403_tambien_con_un_id_que_no_existe(): void
    {
        $this->actingAs($this->miembro)
            ->putJson('/api/admin/usuarios/9999/contrasena-provisional', ['contrasena_provisional' => self::PROVISIONAL])
            ->assertForbidden();
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->putJson("/api/admin/usuarios/{$this->miembro->id}/contrasena-provisional", ['contrasena_provisional' => self::PROVISIONAL])
            ->assertUnauthorized();
    }

    private function asignar(Usuario $usuario): TestResponse
    {
        return $this->actingAs($this->administrador)
            ->putJson("/api/admin/usuarios/{$usuario->id}/contrasena-provisional", ['contrasena_provisional' => self::PROVISIONAL]);
    }
}
