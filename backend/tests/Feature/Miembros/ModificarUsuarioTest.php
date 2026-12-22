<?php

namespace Tests\Feature\Miembros;

use App\Models\Categoria;
use App\Models\Inscripcion;
use App\Models\Tarea;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * PATCH /api/admin/usuarios/{usuario} (modificarUsuario): datos, validación, rol propio,
 * inscripciones existentes y acceso.
 */
class ModificarUsuarioTest extends TestCase
{
    use RefreshDatabase;

    /** Contraseña que asigna UsuarioFactory a todos los usuarios. */
    private const CONTRASENA = 'Demo2027!';

    private Usuario $administrador;

    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');

        $this->administrador = Usuario::factory()->administrador()->create();
    }

    public function test_modifica_todos_los_campos_y_devuelve_el_esquema_usuario(): void
    {
        $this->travelTo(Carbon::parse('2027-01-15 10:00:00'));
        $miembro = Usuario::factory()->create();
        $nuevaCategoria = Categoria::factory()->create(['nombre' => 'Neska']);

        $this->actingAs($this->administrador)
            ->patchJson("/api/admin/usuarios/{$miembro->id}", [
                'nombre' => 'Ane',
                'apellidos' => 'Urdina Ruiz',
                'email' => 'ane@example.com',
                'rol' => 'admin',
                'categoria_id' => $nuevaCategoria->id,
                'anio_ingreso' => 2015,
            ])
            ->assertOk()
            ->assertExactJson(['data' => [
                'id' => $miembro->id,
                'nombre' => 'Ane',
                'apellidos' => 'Urdina Ruiz',
                'email' => 'ane@example.com',
                'rol' => 'admin',
                'categoria' => ['id' => $nuevaCategoria->id, 'nombre' => 'Neska'],
                'anio_ingreso' => 2015,
                'antiguedad' => 12,
                'fecha_baja' => null,
                'created_at' => '2027-01-15T10:00:00+01:00',
            ]]);
        $this->assertDatabaseHas('usuarios', [
            'id' => $miembro->id,
            'nombre' => 'Ane',
            'apellidos' => 'Urdina Ruiz',
            'email' => 'ane@example.com',
            'rol' => 'admin',
            'categoria_id' => $nuevaCategoria->id,
            'anio_ingreso' => 2015,
        ]);
    }

    public function test_los_campos_no_enviados_conservan_su_valor(): void
    {
        $miembro = Usuario::factory()->create();

        $this->actingAs($this->administrador)
            ->patchJson("/api/admin/usuarios/{$miembro->id}", ['nombre' => 'Ane'])
            ->assertOk();

        $this->assertDatabaseHas('usuarios', [
            'id' => $miembro->id,
            'nombre' => 'Ane',
            'apellidos' => $miembro->apellidos,
            'email' => $miembro->email,
            'rol' => 'miembro',
            'categoria_id' => $miembro->categoria_id,
            'anio_ingreso' => $miembro->anio_ingreso,
        ]);
    }

    /** La baja y la contraseña tienen sus propias operaciones. */
    public function test_ignora_la_fecha_de_baja_y_la_contrasena(): void
    {
        $miembro = Usuario::factory()->create();

        $this->actingAs($this->administrador)
            ->patchJson("/api/admin/usuarios/{$miembro->id}", [
                'nombre' => 'Ane',
                'fecha_baja' => now()->toIso8601String(),
                'contrasena' => 'OtraClave2027',
                'password' => 'OtraClave2027',
            ])
            ->assertOk()
            ->assertJsonPath('data.fecha_baja', null);

        $miembro->refresh();
        $this->assertSame('Ane', $miembro->nombre);
        $this->assertTrue($miembro->estaActivo());
        $this->assertTrue(Hash::check(self::CONTRASENA, $miembro->password));
    }

    public function test_modifica_a_un_miembro_de_baja_sin_reactivarlo(): void
    {
        $miembro = Usuario::factory()->create(['fecha_baja' => '2027-08-05 10:00:00']);

        $this->actingAs($this->administrador)
            ->patchJson("/api/admin/usuarios/{$miembro->id}", ['nombre' => 'Ane', 'fecha_baja' => null])
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Ane')
            ->assertJsonPath('data.fecha_baja', '2027-08-05T10:00:00+02:00');
    }

    /** El frontend puede enviar el formulario entero sin que el email cuente como repetido. */
    public function test_reenviar_el_email_del_propio_miembro_no_es_un_error(): void
    {
        $miembro = Usuario::factory()->create();

        $this->actingAs($this->administrador)
            ->patchJson("/api/admin/usuarios/{$miembro->id}", ['email' => $miembro->email])
            ->assertOk()
            ->assertJsonPath('data.email', $miembro->email);
    }

    public function test_rechaza_el_email_de_otro_usuario(): void
    {
        $miembro = Usuario::factory()->create();

        $this->actingAs($this->administrador)
            ->patchJson("/api/admin/usuarios/{$miembro->id}", ['email' => $this->administrador->email])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
        $this->assertDatabaseHas('usuarios', ['id' => $miembro->id, 'email' => $miembro->email]);
    }

    /** @param array<string, mixed> $datos */
    #[DataProvider('datosNoValidos')]
    public function test_valida_los_datos(array $datos, string $campo): void
    {
        /* Se fija el año para que «el año siguiente» sea siempre 2028. */
        $this->travelTo(Carbon::parse('2027-01-15 10:00:00'));
        $miembro = Usuario::factory()->create();

        $this->actingAs($this->administrador)
            ->patchJson("/api/admin/usuarios/{$miembro->id}", $datos)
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
            /* Los campos son opcionales, pero si se envían no pueden quedar vacíos. */
            'nombre vacío' => [['nombre' => ''], 'nombre'],
            'nombre de 101 caracteres' => [['nombre' => Str::repeat('a', 101)], 'nombre'],
            'apellidos de 151 caracteres' => [['apellidos' => Str::repeat('a', 151)], 'apellidos'],
            'email mal formado' => [['email' => 'no-es-un-email'], 'email'],
            'email null' => [['email' => null], 'email'],
            'rol desconocido' => [['rol' => 'superadmin'], 'rol'],
            'rol null' => [['rol' => null], 'rol'],
            'categoría inexistente' => [['categoria_id' => 9999], 'categoria_id'],
            'categoría no numérica' => [['categoria_id' => 'blusa'], 'categoria_id'],
            'año 1900' => [['anio_ingreso' => 1900], 'anio_ingreso'],
            'año siguiente' => [['anio_ingreso' => 2028], 'anio_ingreso'],
            'año no numérico' => [['anio_ingreso' => '2020a'], 'anio_ingreso'],
            'año null' => [['anio_ingreso' => null], 'anio_ingreso'],
        ];
    }

    #[DataProvider('aniosLimite')]
    public function test_acepta_los_anios_limite(int $anio): void
    {
        $this->travelTo(Carbon::parse('2027-01-15 10:00:00'));
        $miembro = Usuario::factory()->create();

        $this->actingAs($this->administrador)
            ->patchJson("/api/admin/usuarios/{$miembro->id}", ['anio_ingreso' => $anio])
            ->assertOk()
            ->assertJsonPath('data.anio_ingreso', $anio);
    }

    /** @return array<string, array{int}> */
    public static function aniosLimite(): array
    {
        return ['1901' => [1901], 'el año actual' => [2027]];
    }

    /** La petición entera se rechaza: tampoco cambia el nombre. */
    public function test_un_administrador_no_puede_quitarse_su_propio_rol(): void
    {
        $nombre = $this->administrador->nombre;

        $this->actingAs($this->administrador)
            ->patchJson("/api/admin/usuarios/{$this->administrador->id}", ['nombre' => 'Ane', 'rol' => 'miembro'])
            ->assertUnprocessable()
            ->assertExactJson([
                'message' => 'No puedes quitarte tu propio rol de administrador.',
                'codigo' => 'accion_sobre_uno_mismo',
            ]);
        $this->assertDatabaseHas('usuarios', ['id' => $this->administrador->id, 'nombre' => $nombre, 'rol' => 'admin']);
    }

    public function test_los_errores_de_validacion_van_antes_que_el_del_rol_propio(): void
    {
        $this->actingAs($this->administrador)
            ->patchJson("/api/admin/usuarios/{$this->administrador->id}", ['email' => 'no-es-un-email', 'rol' => 'miembro'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email'])
            ->assertJsonMissingPath('codigo');
    }

    /** Reenviar el rol que ya tiene no es quitárselo. */
    public function test_un_administrador_puede_modificar_sus_propios_datos(): void
    {
        $this->actingAs($this->administrador)
            ->patchJson("/api/admin/usuarios/{$this->administrador->id}", ['nombre' => 'Ane', 'rol' => 'admin'])
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Ane')
            ->assertJsonPath('data.rol', 'admin');
    }

    public function test_puede_quitar_el_rol_a_otro_administrador(): void
    {
        $otro = Usuario::factory()->administrador()->create();

        $this->actingAs($this->administrador)
            ->patchJson("/api/admin/usuarios/{$otro->id}", ['rol' => 'miembro'])
            ->assertOk()
            ->assertJsonPath('data.rol', 'miembro');
        $this->assertFalse($otro->fresh()->esAdmin());
    }

    /**
     * Dos navegadores con la sesión abierta. El middleware admin lee el rol en cada petición,
     * así que el otro administrador pierde el acceso a /api/admin sin cerrar sesión.
     */
    public function test_quien_pierde_el_rol_recibe_403_en_su_siguiente_peticion(): void
    {
        /* Con el driver array, las sesiones no se guardan entre peticiones ni se distinguen
        por la cookie. */
        config(['session.driver' => 'database']);
        $otro = Usuario::factory()->administrador()->create();
        $sesionOtro = $this->iniciarSesion($otro);
        $this->conSesion($sesionOtro)->getJson('/api/admin/usuarios')->assertOk();

        $sesionAdministrador = $this->iniciarSesion($this->administrador);
        $this->conSesion($sesionAdministrador)
            ->patchJson("/api/admin/usuarios/{$otro->id}", ['rol' => 'miembro'])
            ->assertOk();

        $this->conSesion($sesionOtro)->getJson('/api/admin/usuarios')->assertForbidden();
        /* Sigue con la sesión abierta, ahora como miembro. */
        $this->conSesion($sesionOtro)->getJson('/api/yo')->assertOk()->assertJsonPath('data.rol', 'miembro');
    }

    public function test_puede_hacer_administrador_a_un_miembro(): void
    {
        $miembro = Usuario::factory()->create();

        $this->actingAs($this->administrador)
            ->patchJson("/api/admin/usuarios/{$miembro->id}", ['rol' => 'admin'])
            ->assertOk()
            ->assertJsonPath('data.rol', 'admin');
    }

    /**
     * Deja de cumplir la categoría y la antigüedad mínima de sus tareas, y aun así sus
     * inscripciones siguen igual.
     */
    public function test_cambiar_la_categoria_o_el_anio_no_modifica_sus_inscripciones(): void
    {
        $blusa = Categoria::factory()->create(['nombre' => 'Blusa']);
        $neska = Categoria::factory()->create(['nombre' => 'Neska']);
        $miembro = Usuario::factory()->enCategoria($blusa)->create(['anio_ingreso' => 2010]);

        $confirmada = $this->inscripcionEnTareaParaBlusas($miembro);
        $enEspera = $this->inscripcionEnTareaParaBlusas($miembro, enEspera: true);

        $this->actingAs($this->administrador)
            ->patchJson("/api/admin/usuarios/{$miembro->id}", [
                'categoria_id' => $neska->id,
                'anio_ingreso' => now()->year,
            ])
            ->assertOk();

        $this->assertDatabaseCount('inscripciones', 2);
        $this->assertDatabaseHas('inscripciones', ['id' => $confirmada->id, 'estado' => 'confirmada', 'cancelada_at' => null]);
        $this->assertDatabaseHas('inscripciones', ['id' => $enEspera->id, 'estado' => 'en_espera', 'cancelada_at' => null]);
    }

    public function test_un_id_que_no_existe_responde_404(): void
    {
        $this->actingAs($this->administrador)
            ->patchJson('/api/admin/usuarios/9999', ['nombre' => 'Ane'])
            ->assertNotFound()
            ->assertExactJson(['message' => 'No se ha encontrado el recurso.']);
    }

    public function test_un_miembro_recibe_403_y_no_cambia_nada(): void
    {
        $miembro = Usuario::factory()->create();

        $this->actingAs($miembro)
            ->patchJson("/api/admin/usuarios/{$miembro->id}", ['rol' => 'admin'])
            ->assertForbidden();
        $this->assertFalse($miembro->fresh()->esAdmin());
    }

    /** El rol se comprueba antes de buscar el miembro: no revela qué ids existen. */
    public function test_un_miembro_recibe_403_tambien_con_un_id_que_no_existe(): void
    {
        $this->actingAs(Usuario::factory()->create())
            ->patchJson('/api/admin/usuarios/9999', ['nombre' => 'Ane'])
            ->assertForbidden();
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->patchJson("/api/admin/usuarios/{$this->administrador->id}", ['nombre' => 'Ane'])
            ->assertUnauthorized();
    }

    /** Tarea publicada solo para blusas y con 10 años de antigüedad mínima. */
    private function inscripcionEnTareaParaBlusas(Usuario $miembro, bool $enEspera = false): Inscripcion
    {
        $tarea = Tarea::factory()->create(['estado' => 'publicada', 'antiguedad_minima' => 10]);
        $tarea->categoriasPermitidas()->attach($miembro->categoria_id);

        $inscripcion = Inscripcion::factory()->para($tarea, $miembro);

        return ($enEspera ? $inscripcion->enEspera() : $inscripcion)->create();
    }

    /** Inicia sesión desde un "navegador" nuevo y devuelve el id de su sesión. */
    private function iniciarSesion(Usuario $usuario): string
    {
        $this->nuevaPeticion();

        /* Sin la cookie de la sesión anterior, para que cada login abra una sesión distinta. */
        $this->defaultCookies = [];

        $respuesta = $this->postJson('/api/login', ['email' => $usuario->email, 'contrasena' => self::CONTRASENA]);
        $respuesta->assertOk();

        return $respuesta->getCookie(config('session.cookie'))->getValue();
    }

    /** La siguiente petición envía la cookie de esa sesión, como el navegador que la abrió. */
    private function conSesion(string $id): static
    {
        $this->nuevaPeticion();

        /* patchJson() y getJson() solo envían cookies con withCredentials(). */
        return $this->withCredentials()->withCookie(config('session.cookie'), $id);
    }

    /**
     * En producción cada petición empieza de cero. En las pruebas, la aplicación conserva entre
     * peticiones el usuario de los guards y los datos del almacén de sesión: sin olvidarlos, la
     * petición se haría con el usuario de la anterior.
     */
    private function nuevaPeticion(): void
    {
        $this->app['auth']->forgetGuards();
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
    }
}
