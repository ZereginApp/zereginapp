<?php

namespace Tests\Feature\Miembros;

use App\Models\Categoria;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\VariosNavegadores;
use Tests\TestCase;

/**
 * POST /api/admin/usuarios (crearUsuario): esquema, contraseña provisional, validación,
 * unicidad del email y acceso.
 */
class CrearUsuarioTest extends TestCase
{
    use RefreshDatabase, VariosNavegadores;

    private const PROVISIONAL = 'Provisional27';

    private Usuario $administrador;

    private Categoria $categoria;

    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');

        /* Se fija el año para que «el año siguiente» sea siempre 2028. */
        $this->travelTo(Carbon::parse('2027-01-15 10:00:00'));

        $this->administrador = Usuario::factory()->administrador()->create();
        $this->categoria = Categoria::factory()->create(['nombre' => 'Neska']);
    }

    /**
     * Petición correcta con los siete campos.
     *
     * @return array<string, mixed>
     */
    private function datosValidos(): array
    {
        return [
            'nombre' => 'Ane',
            'apellidos' => 'Urdina Ruiz',
            'email' => 'ane@cuadrilla.test',
            'rol' => 'miembro',
            'categoria_id' => $this->categoria->id,
            'anio_ingreso' => 2015,
            'contrasena_provisional' => self::PROVISIONAL,
        ];
    }

    public function test_responde_201_con_el_esquema_usuario_y_sin_la_contrasena(): void
    {
        $respuesta = $this->actingAs($this->administrador)->postJson('/api/admin/usuarios', $this->datosValidos());

        $id = Usuario::where('email', 'ane@cuadrilla.test')->value('id');
        $respuesta->assertCreated()
            ->assertExactJson(['data' => [
                'id' => $id,
                'nombre' => 'Ane',
                'apellidos' => 'Urdina Ruiz',
                'email' => 'ane@cuadrilla.test',
                'rol' => 'miembro',
                'categoria' => ['id' => $this->categoria->id, 'nombre' => 'Neska'],
                'anio_ingreso' => 2015,
                'antiguedad' => 12,
                'fecha_baja' => null,
                'created_at' => '2027-01-15T10:00:00+01:00',
            ]]);
    }

    public function test_guarda_la_contrasena_cifrada(): void
    {
        $this->actingAs($this->administrador)
            ->postJson('/api/admin/usuarios', $this->datosValidos())
            ->assertCreated();

        $guardada = Usuario::where('email', 'ane@cuadrilla.test')->value('password');
        $this->assertNotSame(self::PROVISIONAL, $guardada);
        $this->assertTrue(Hash::check(self::PROVISIONAL, $guardada));
    }

    /** contrasena_provisional está en el except de TrimStrings: sus espacios forman parte de ella. */
    public function test_no_recorta_los_espacios_de_la_contrasena(): void
    {
        $this->actingAs($this->administrador)
            ->postJson('/api/admin/usuarios', ['contrasena_provisional' => ' Provisional 27 '] + $this->datosValidos())
            ->assertCreated();

        $this->assertTrue(Hash::check(' Provisional 27 ', Usuario::where('email', 'ane@cuadrilla.test')->value('password')));
    }

    public function test_el_miembro_nuevo_inicia_sesion_con_la_contrasena_provisional(): void
    {
        /* Con el driver array, la sesión del login no se guarda para la petición siguiente. */
        config(['session.driver' => 'database']);
        $this->actingAs($this->administrador)
            ->postJson('/api/admin/usuarios', $this->datosValidos())
            ->assertCreated();

        $sesion = $this->iniciarSesion(Usuario::where('email', 'ane@cuadrilla.test')->firstOrFail(), self::PROVISIONAL);

        $this->conSesion($sesion)->getJson('/api/yo')
            ->assertOk()
            ->assertJsonPath('data.email', 'ane@cuadrilla.test');
    }

    /** fecha_baja no tiene regla: un alta siempre es de un miembro activo. */
    public function test_ignora_la_fecha_de_baja(): void
    {
        $this->actingAs($this->administrador)
            ->postJson('/api/admin/usuarios', ['fecha_baja' => now()->toIso8601String()] + $this->datosValidos())
            ->assertCreated()
            ->assertJsonPath('data.fecha_baja', null);
    }

    #[DataProvider('camposObligatorios')]
    public function test_todos_los_campos_son_obligatorios(string $campo): void
    {
        $datos = $this->datosValidos();
        unset($datos[$campo]);

        $this->actingAs($this->administrador)
            ->postJson('/api/admin/usuarios', $datos)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$campo]);
        $this->assertDatabaseCount('usuarios', 1);
    }

    /** @return array<string, array{string}> */
    public static function camposObligatorios(): array
    {
        $campos = ['nombre', 'apellidos', 'email', 'rol', 'categoria_id', 'anio_ingreso', 'contrasena_provisional'];

        return array_combine($campos, array_map(fn (string $campo) => [$campo], $campos));
    }

    /** @param array<string, mixed> $datos */
    #[DataProvider('datosNoValidos')]
    public function test_valida_los_datos(array $datos, string $campo): void
    {
        $this->actingAs($this->administrador)
            ->postJson('/api/admin/usuarios', $datos + $this->datosValidos())
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$campo]);
        $this->assertDatabaseCount('usuarios', 1);
    }

    /**
     * Cada caso: los datos que sustituyen a los válidos y el campo que debe tener el error.
     * Las mismas reglas que en modificarUsuario, más la contraseña provisional.
     *
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function datosNoValidos(): array
    {
        return [
            'contraseña de 7 caracteres' => [['contrasena_provisional' => '1234567'], 'contrasena_provisional'],
            'nombre vacío' => [['nombre' => ''], 'nombre'],
            'nombre de 101 caracteres' => [['nombre' => Str::repeat('a', 101)], 'nombre'],
            'apellidos de 151 caracteres' => [['apellidos' => Str::repeat('a', 151)], 'apellidos'],
            'email mal formado' => [['email' => 'no-es-un-email'], 'email'],
            'rol desconocido' => [['rol' => 'superadmin'], 'rol'],
            'categoría inexistente' => [['categoria_id' => 9999], 'categoria_id'],
            'año 1900' => [['anio_ingreso' => 1900], 'anio_ingreso'],
            'año siguiente' => [['anio_ingreso' => 2028], 'anio_ingreso'],
        ];
    }

    public function test_rechaza_el_email_de_un_miembro_de_baja(): void
    {
        Usuario::factory()->deBaja()->create(['email' => 'ane@cuadrilla.test']);

        $this->actingAs($this->administrador)
            ->postJson('/api/admin/usuarios', $this->datosValidos())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_rechaza_un_email_registrado_aunque_cambien_las_mayusculas(): void
    {
        Usuario::factory()->create(['email' => 'ane@cuadrilla.test']);

        $this->actingAs($this->administrador)
            ->postJson('/api/admin/usuarios', ['email' => 'Ane@Cuadrilla.test'] + $this->datosValidos())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
        $this->assertDatabaseCount('usuarios', 2);
    }

    public function test_guarda_el_email_en_minusculas(): void
    {
        $this->actingAs($this->administrador)
            ->postJson('/api/admin/usuarios', ['email' => 'Ane@Cuadrilla.TEST'] + $this->datosValidos())
            ->assertCreated()
            ->assertJsonPath('data.email', 'ane@cuadrilla.test');
        $this->assertDatabaseHas('usuarios', ['email' => 'ane@cuadrilla.test']);
    }

    public function test_un_miembro_recibe_403_y_no_se_crea_nadie(): void
    {
        $this->actingAs(Usuario::factory()->create())
            ->postJson('/api/admin/usuarios', $this->datosValidos())
            ->assertForbidden();
        $this->assertDatabaseMissing('usuarios', ['email' => 'ane@cuadrilla.test']);
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->postJson('/api/admin/usuarios', $this->datosValidos())->assertUnauthorized();
    }
}
