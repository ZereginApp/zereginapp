<?php

namespace Tests\Feature\Perfil;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * PUT /api/yo/contrasena (cambiarMiContrasena): validación, cierre de las otras sesiones y
 * límite de intentos fallidos.
 */
class CambiarMiContrasenaTest extends TestCase
{
    use RefreshDatabase;

    /** Contraseña que asigna UsuarioFactory a todos los usuarios. */
    private const CONTRASENA = 'Demo2027!';

    /** Contraseña nueva válida: 8 caracteres o más y distinta de la actual. */
    private const NUEVA = 'NuevaClave2027';

    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');

        /* El driver array no guarda las sesiones en ninguna tabla: con él no se pueden cerrar
        las otras sesiones (y Sesiones deja un aviso en el log). */
        config(['session.driver' => 'database']);
    }

    /**
     * Petición correcta: la contraseña actual de la factory y la nueva, confirmada.
     *
     * @return array<string, string>
     */
    private function datosValidos(): array
    {
        return [
            'contrasena_actual' => self::CONTRASENA,
            'contrasena' => self::NUEVA,
            'contrasena_confirmation' => self::NUEVA,
        ];
    }

    public function test_cambia_la_contrasena(): void
    {
        $usuario = Usuario::factory()->create();

        $this->actingAs($usuario)->putJson('/api/yo/contrasena', $this->datosValidos())->assertNoContent();

        $this->postJson('/api/login', ['email' => $usuario->email, 'contrasena' => self::CONTRASENA])
            ->assertUnprocessable();
        $this->postJson('/api/login', ['email' => $usuario->email, 'contrasena' => self::NUEVA])
            ->assertOk();
    }

    public function test_rechaza_una_contrasena_actual_incorrecta(): void
    {
        $usuario = Usuario::factory()->create();

        $this->actingAs($usuario)
            ->putJson('/api/yo/contrasena', ['contrasena_actual' => 'incorrecta'] + $this->datosValidos())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['contrasena_actual' => 'La contraseña es incorrecta.']);
        $this->assertTrue(Hash::check(self::CONTRASENA, $usuario->fresh()->password));
    }

    /** @param array<string, string> $datos */
    #[DataProvider('datosNoValidos')]
    public function test_valida_los_datos(array $datos, string $campo): void
    {
        $usuario = Usuario::factory()->create();

        $this->actingAs($usuario)
            ->putJson('/api/yo/contrasena', $datos)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$campo]);
        $this->assertTrue(Hash::check(self::CONTRASENA, $usuario->fresh()->password));
    }

    /**
     * Cada caso: los datos enviados y el campo que debe tener el error.
     *
     * @return array<string, array{array<string, string>, string}>
     */
    public static function datosNoValidos(): array
    {
        return [
            'menos de 8 caracteres' => [[
                'contrasena_actual' => self::CONTRASENA,
                'contrasena' => 'Corta1!',
                'contrasena_confirmation' => 'Corta1!',
            ], 'contrasena'],
            'confirmación que no coincide' => [[
                'contrasena_actual' => self::CONTRASENA,
                'contrasena' => self::NUEVA,
                'contrasena_confirmation' => 'OtraClave2027',
            ], 'contrasena'],
            'igual a la actual' => [[
                'contrasena_actual' => self::CONTRASENA,
                'contrasena' => self::CONTRASENA,
                'contrasena_confirmation' => self::CONTRASENA,
            ], 'contrasena'],
            'sin contraseña actual' => [[
                'contrasena' => self::NUEVA,
                'contrasena_confirmation' => self::NUEVA,
            ], 'contrasena_actual'],
            'sin contraseña nueva' => [[
                'contrasena_actual' => self::CONTRASENA,
            ], 'contrasena'],
        ];
    }

    /**
     * Los campos de contraseña están exceptuados de TrimStrings en bootstrap/app.php.
     */
    public function test_no_recorta_los_espacios_de_la_contrasena_nueva(): void
    {
        $usuario = Usuario::factory()->create();

        $this->actingAs($usuario)
            ->putJson('/api/yo/contrasena', [
                'contrasena_actual' => self::CONTRASENA,
                'contrasena' => ' Nueva clave 27 ',
                'contrasena_confirmation' => ' Nueva clave 27 ',
            ])
            ->assertNoContent();
        $this->assertTrue(Hash::check(' Nueva clave 27 ', $usuario->fresh()->password));
    }

    /**
     * Dos dispositivos con la sesión abierta: el que cambia la contraseña la conserva, con un
     * id nuevo, y el otro la pierde.
     */
    public function test_conserva_la_sesion_actual_con_un_id_nuevo_y_cierra_las_demas(): void
    {
        $usuario = Usuario::factory()->create();
        $sesionA = $this->iniciarSesion($usuario);
        $sesionB = $this->iniciarSesion($usuario);

        $respuesta = $this->conSesion($sesionB)->putJson('/api/yo/contrasena', $this->datosValidos());

        $respuesta->assertNoContent();
        $sesionB2 = $respuesta->getCookie(config('session.cookie'))->getValue();
        $this->assertNotSame($sesionB, $sesionB2);

        /* Antes de las peticiones siguientes: con la cookie de una sesión borrada, Laravel crea
        otra vacía (sin usuario) con el mismo id. */
        $this->assertDatabaseMissing('sessions', ['id' => $sesionA]);
        $this->assertDatabaseMissing('sessions', ['id' => $sesionB]);
        $this->assertDatabaseHas('sessions', ['id' => $sesionB2, 'user_id' => $usuario->id]);

        $this->conSesion($sesionA)->getJson('/api/yo')->assertUnauthorized();
        $this->conSesion($sesionB2)->getJson('/api/yo')->assertOk()->assertJsonPath('data.id', $usuario->id);
    }

    /**
     * El noveno intento se bloquea aunque los datos sean correctos: el limitador actúa antes
     * del controlador.
     */
    public function test_bloquea_tras_ocho_intentos_fallidos_en_un_minuto(): void
    {
        $usuario = Usuario::factory()->create();
        $this->actingAs($usuario);

        $this->fallarIntentos(8);

        $this->putJson('/api/yo/contrasena', $this->datosValidos())->assertTooManyRequests();
        $this->assertTrue(Hash::check(self::CONTRASENA, $usuario->fresh()->password));
    }

    /**
     * El bloqueo de un usuario no afecta a los demás: la clave del limitador es su id.
     */
    public function test_el_limite_de_intentos_es_por_usuario(): void
    {
        $bloqueado = Usuario::factory()->create();
        $otro = Usuario::factory()->create();

        $this->actingAs($bloqueado);
        $this->fallarIntentos(8);
        $this->putJson('/api/yo/contrasena', $this->datosValidos())->assertTooManyRequests();

        $this->actingAs($otro)->putJson('/api/yo/contrasena', $this->datosValidos())->assertNoContent();
    }

    /**
     * after() solo cuenta las respuestas 422. Si contara también el cambio correcto, el
     * octavo fallo ya daría 429.
     */
    public function test_solo_cuentan_los_intentos_fallidos(): void
    {
        $usuario = Usuario::factory()->create();
        $this->actingAs($usuario);

        $this->fallarIntentos(7);
        $this->putJson('/api/yo/contrasena', $this->datosValidos())->assertNoContent();

        /* Octavo fallo: aún no se bloquea. El siguiente, sí. */
        $this->fallarIntentos(1);
        $this->putJson('/api/yo/contrasena', $this->datosValidos())->assertTooManyRequests();
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->putJson('/api/yo/contrasena', $this->datosValidos())->assertUnauthorized();
    }

    /** Envía intentos con una contraseña actual incorrecta y comprueba que dan 422. */
    private function fallarIntentos(int $cuantos): void
    {
        for ($intento = 1; $intento <= $cuantos; $intento++) {
            $this->putJson('/api/yo/contrasena', ['contrasena_actual' => 'incorrecta'] + $this->datosValidos())
                ->assertUnprocessable();
        }
    }

    /** Inicia sesión desde un "dispositivo" nuevo y devuelve el id de su sesión. */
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

        /* putJson() y getJson() solo envían cookies con withCredentials(). */
        return $this->withCredentials()->withCookie(config('session.cookie'), $id);
    }

    /**
     * En producción cada petición empieza de cero. En las pruebas, la aplicación conserva entre
     * peticiones el usuario de los guards y los datos del almacén de sesión, que harían pasar
     * por autenticada una sesión ya borrada.
     */
    private function nuevaPeticion(): void
    {
        $this->app['auth']->forgetGuards();
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
    }
}
