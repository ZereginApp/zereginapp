<?php

namespace Tests\Feature\Perfil;

use App\Models\Categoria;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * PATCH /api/yo (modificarMiPerfil): datos de contacto, datos que solo cambia un
 * administrador y validación.
 */
class ModificarMiPerfilTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');
    }

    public function test_modifica_nombre_apellidos_y_email(): void
    {
        $usuario = Usuario::factory()->create();

        $respuesta = $this->actingAs($usuario)->patchJson('/api/yo', [
            'nombre' => 'Ander',
            'apellidos' => 'Etxeberria Ruiz',
            'email' => 'ander@example.com',
        ]);

        $respuesta->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'id', 'nombre', 'apellidos', 'email', 'rol',
                    'categoria' => ['id', 'nombre'],
                    'anio_ingreso', 'antiguedad',
                ],
            ])
            ->assertJsonPath('data.nombre', 'Ander')
            ->assertJsonPath('data.apellidos', 'Etxeberria Ruiz')
            ->assertJsonPath('data.email', 'ander@example.com');
        $this->assertDatabaseHas('usuarios', [
            'id' => $usuario->id,
            'nombre' => 'Ander',
            'apellidos' => 'Etxeberria Ruiz',
            'email' => 'ander@example.com',
        ]);
    }

    public function test_los_campos_no_enviados_conservan_su_valor(): void
    {
        $usuario = Usuario::factory()->create();

        $this->actingAs($usuario)->patchJson('/api/yo', ['nombre' => 'Ander'])->assertOk();

        $this->assertDatabaseHas('usuarios', [
            'id' => $usuario->id,
            'nombre' => 'Ander',
            'apellidos' => $usuario->apellidos,
            'email' => $usuario->email,
        ]);
    }

    /**
     * RF02.4: rol, categoría, año de ingreso y baja solo los cambia un administrador.
     */
    public function test_un_miembro_no_puede_hacerse_administrador_ni_cambiar_otros_datos(): void
    {
        $usuario = Usuario::factory()->create(['anio_ingreso' => 2015]);
        $otraCategoria = Categoria::factory()->create();

        $respuesta = $this->actingAs($usuario)->patchJson('/api/yo', [
            'nombre' => 'Ander',
            'rol' => 'admin',
            'categoria_id' => $otraCategoria->id,
            'anio_ingreso' => 1990,
            'fecha_baja' => now()->toIso8601String(),
        ]);

        $respuesta->assertOk()->assertJsonPath('data.rol', 'miembro');
        $usuario->refresh();
        $this->assertSame('Ander', $usuario->nombre);
        $this->assertFalse($usuario->esAdmin());
        $this->assertNotSame($otraCategoria->id, $usuario->categoria_id);
        $this->assertSame(2015, $usuario->anio_ingreso);
        $this->assertTrue($usuario->estaActivo());
    }

    /**
     * La regla unique ignora al propio usuario: el frontend puede enviar el formulario entero.
     */
    public function test_reenviar_su_propio_email_no_es_un_error(): void
    {
        $usuario = Usuario::factory()->create();

        $this->actingAs($usuario)
            ->patchJson('/api/yo', ['email' => $usuario->email])
            ->assertOk()
            ->assertJsonPath('data.email', $usuario->email);
    }

    public function test_rechaza_el_email_de_otro_usuario(): void
    {
        $usuario = Usuario::factory()->create();
        $otro = Usuario::factory()->create();

        $this->actingAs($usuario)
            ->patchJson('/api/yo', ['email' => $otro->email])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
        $this->assertDatabaseHas('usuarios', ['id' => $usuario->id, 'email' => $usuario->email]);
    }

    public function test_guarda_el_email_en_minusculas(): void
    {
        $usuario = Usuario::factory()->create();

        $this->actingAs($usuario)
            ->patchJson('/api/yo', ['email' => 'Ane@Cuadrilla.TEST'])
            ->assertOk()
            ->assertJsonPath('data.email', 'ane@cuadrilla.test');
        $this->assertDatabaseHas('usuarios', ['id' => $usuario->id, 'email' => 'ane@cuadrilla.test']);
    }

    public function test_rechaza_el_email_de_otro_usuario_aunque_cambien_las_mayusculas(): void
    {
        $usuario = Usuario::factory()->create();
        Usuario::factory()->create(['email' => 'ane@cuadrilla.test']);

        $this->actingAs($usuario)
            ->patchJson('/api/yo', ['email' => 'Ane@Cuadrilla.test'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    /** @param array<string, mixed> $datos */
    #[DataProvider('datosNoValidos')]
    public function test_valida_los_datos(array $datos, string $campo): void
    {
        $usuario = Usuario::factory()->create();

        $this->actingAs($usuario)
            ->patchJson('/api/yo', $datos)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$campo]);
    }

    /**
     * Cada caso: los datos enviados y el campo que debe tener el error.
     *
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function datosNoValidos(): array
    {
        return [
            'email mal formado' => [['email' => 'no-es-un-email'], 'email'],
            /* Válido salvo por la longitud: si no, fallaría por otra regla de email. */
            'email de 191 caracteres' => [['email' => 'ander@'.Str::repeat('a', 63).'.'.Str::repeat('b', 63).'.'.Str::repeat('c', 55).'.com'], 'email'],
            'nombre de 101 caracteres' => [['nombre' => Str::repeat('a', 101)], 'nombre'],
            'apellidos de 151 caracteres' => [['apellidos' => Str::repeat('a', 151)], 'apellidos'],
            /* Los campos son opcionales, pero si se envían no pueden quedar vacíos. */
            'nombre vacío' => [['nombre' => ''], 'nombre'],
            'email null' => [['email' => null], 'email'],
        ];
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->patchJson('/api/yo', ['nombre' => 'Ander'])->assertUnauthorized();
    }
}
