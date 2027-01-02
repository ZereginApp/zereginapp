<?php

namespace Tests\Feature\Autenticacion;

use App\Models\Usuario;
use Illuminate\Auth\SessionGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * POST /api/login (iniciarSesion): credenciales, baja, validación, regeneración de la sesión
 * y límite de intentos.
 */
class InicioSesionTest extends TestCase
{
    use RefreshDatabase;

    /** Contraseña que asigna UsuarioFactory a todos los usuarios. */
    private const CONTRASENA = 'Demo2027!';

    /** Esquema UsuarioActual del contrato, dentro de "data". */
    private const ESTRUCTURA_USUARIO_ACTUAL = [
        'data' => [
            'id', 'nombre', 'apellidos', 'email', 'rol',
            'categoria' => ['id', 'nombre'],
            'anio_ingreso', 'antiguedad',
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión y el login
        falla con "Session store not set on request". */
        $this->withHeader('Origin', 'http://localhost:4200');
    }

    public function test_inicia_sesion_con_credenciales_correctas(): void
    {
        $usuario = Usuario::factory()->create();

        $respuesta = $this->postJson('/api/login', ['email' => $usuario->email, 'contrasena' => self::CONTRASENA]);

        $respuesta->assertOk()
            ->assertJsonStructure(self::ESTRUCTURA_USUARIO_ACTUAL)
            ->assertJsonPath('data.id', $usuario->id)
            ->assertJsonPath('data.categoria.id', $usuario->categoria_id);
        $this->assertAuthenticatedAs($usuario);
    }

    /** El email se pasa a minúsculas antes de buscarlo: en SQLite, si no, no lo encontraría. */
    public function test_el_email_no_distingue_mayusculas(): void
    {
        $usuario = Usuario::factory()->create(['email' => 'ane@cuadrilla.test']);

        $this->postJson('/api/login', ['email' => 'Ane@Cuadrilla.TEST', 'contrasena' => self::CONTRASENA])
            ->assertOk()
            ->assertJsonPath('data.id', $usuario->id);
    }

    /**
     * El Resource es una lista blanca: ni datos sensibles ni los que solo ve el administrador
     * (fecha_baja y created_at son del esquema Usuario).
     */
    public function test_la_respuesta_no_expone_datos_internos(): void
    {
        $usuario = Usuario::factory()->create();

        $respuesta = $this->postJson('/api/login', ['email' => $usuario->email, 'contrasena' => self::CONTRASENA]);

        $respuesta->assertOk()
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token')
            ->assertJsonMissingPath('data.fecha_baja')
            ->assertJsonMissingPath('data.created_at');
    }

    public function test_rechaza_una_contrasena_incorrecta(): void
    {
        $usuario = Usuario::factory()->create();

        $respuesta = $this->postJson('/api/login', ['email' => $usuario->email, 'contrasena' => 'incorrecta']);

        $respuesta->assertUnprocessable()->assertJsonValidationErrors(['email' => __('auth.failed')]);
        $this->assertGuest();
    }

    /**
     * RF01.4: la respuesta no revela si el email existe.
     */
    public function test_un_email_inexistente_recibe_el_mismo_mensaje_que_una_contrasena_incorrecta(): void
    {
        $usuario = Usuario::factory()->create();

        $contrasenaIncorrecta = $this->postJson('/api/login', ['email' => $usuario->email, 'contrasena' => 'incorrecta']);
        $emailInexistente = $this->postJson('/api/login', ['email' => 'nadie@example.com', 'contrasena' => 'incorrecta']);

        $emailInexistente->assertUnprocessable();
        $this->assertSame($contrasenaIncorrecta->json('errors.email'), $emailInexistente->json('errors.email'));
        $this->assertSame($contrasenaIncorrecta->json('message'), $emailInexistente->json('message'));
        $this->assertGuest();
    }

    /**
     * Protege el orden de las comprobaciones: credenciales primero y baja después. Si se
     * invirtiera, cualquiera podría saber quién está de baja sin conocer su contraseña.
     */
    public function test_un_miembro_de_baja_con_contrasena_incorrecta_recibe_el_error_generico(): void
    {
        $usuario = Usuario::factory()->deBaja()->create();

        $respuesta = $this->postJson('/api/login', ['email' => $usuario->email, 'contrasena' => 'incorrecta']);

        $respuesta->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => __('auth.failed')])
            ->assertJsonMissingPath('codigo');
        $this->assertGuest();
    }

    /**
     * RF01.5: con la contraseña correcta se le informa de la baja, pero no se abre la sesión.
     */
    public function test_un_miembro_de_baja_con_contrasena_correcta_no_inicia_sesion(): void
    {
        $usuario = Usuario::factory()->deBaja()->create();

        $respuesta = $this->postJson('/api/login', ['email' => $usuario->email, 'contrasena' => self::CONTRASENA]);

        $respuesta->assertForbidden()->assertJsonPath('codigo', 'usuario_de_baja');
        $this->assertGuest();
    }

    /**
     * Las contraseñas están exceptuadas de TrimStrings en bootstrap/app.php.
     */
    public function test_no_recorta_los_espacios_de_la_contrasena(): void
    {
        /* Con la factory, el hash conserva los espacios: no pasa por TrimStrings al guardarse. */
        $usuario = Usuario::factory()->create(['password' => ' Demo2027! ']);

        $this->postJson('/api/login', ['email' => $usuario->email, 'contrasena' => ' Demo2027! '])->assertOk();
        $this->assertAuthenticatedAs($usuario);
    }

    /** @param array<string, mixed> $datos */
    #[DataProvider('datosNoValidos')]
    public function test_valida_los_datos(array $datos, string $campo): void
    {
        $respuesta = $this->postJson('/api/login', $datos);

        $respuesta->assertUnprocessable()->assertJsonValidationErrors([$campo]);
        $this->assertGuest();
    }

    /**
     * Cada caso: los datos enviados y el campo que debe tener el error.
     *
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function datosNoValidos(): array
    {
        return [
            'sin email' => [['contrasena' => self::CONTRASENA], 'email'],
            'email mal formado' => [['email' => 'no-es-un-email', 'contrasena' => self::CONTRASENA], 'email'],
            /* El limitador lee el email antes de la validación: con un array respondía 500. */
            'email que no es texto' => [['email' => ['ane@example.com'], 'contrasena' => self::CONTRASENA], 'email'],
            'sin contraseña' => [['email' => 'ane@example.com'], 'contrasena'],
            'recordar no booleano' => [['email' => 'ane@example.com', 'contrasena' => self::CONTRASENA, 'recordar' => 'si'], 'recordar'],
        ];
    }

    public function test_sin_recordar_la_cookie_de_sesion_expira_al_cerrar_y_no_crea_cookie_remember(): void
    {
        $usuario = Usuario::factory()->create();
        /** @var SessionGuard $guard */
        $guard = Auth::guard('web');

        $respuesta = $this->postJson('/api/login', [
            'email' => $usuario->email,
            'contrasena' => self::CONTRASENA,
            'recordar' => false,
        ]);

        $respuesta->assertOk()
            ->assertCookieMissing($guard->getRecallerName());
        $this->assertSame(0, $respuesta->getCookie(config('session.cookie'))->getExpiresTime());
        $this->assertNull($usuario->fresh()->remember_token);
    }

    public function test_con_recordar_crea_cookie_persistente(): void
    {
        $usuario = Usuario::factory()->create();
        /** @var SessionGuard $guard */
        $guard = Auth::guard('web');

        $respuesta = $this->postJson('/api/login', [
            'email' => $usuario->email,
            'contrasena' => self::CONTRASENA,
            'recordar' => true,
        ]);

        $respuesta->assertOk();
        $cookieRecaller = $respuesta->getCookie($guard->getRecallerName());
        $this->assertNotNull($cookieRecaller);
        $this->assertGreaterThan(0, $cookieRecaller->getExpiresTime());
        $this->assertNotNull($usuario->fresh()->remember_token);
    }

    /**
     * Protección contra la fijación de sesión. Auth::login() ya cambia el id por su cuenta,
     * así que esta prueba comprueba el resultado (el id cambia), no la llamada a regenerate().
     */
    public function test_regenera_la_sesion_al_iniciarla(): void
    {
        $usuario = Usuario::factory()->create();
        $idInicial = Str::random(40);

        /* postJson() solo envía cookies con withCredentials(). */
        $this->withCredentials()->withCookie(config('session.cookie'), $idInicial);

        /* Control: sin iniciar sesión, el servidor conserva el id que le enviamos. Demuestra que
        la cookie llega y que el cambio posterior se debe al inicio de sesión. */
        $fallido = $this->postJson('/api/login', ['email' => $usuario->email, 'contrasena' => 'incorrecta']);
        $this->assertSame($idInicial, $fallido->getCookie(config('session.cookie'))->getValue());

        $respuesta = $this->postJson('/api/login', ['email' => $usuario->email, 'contrasena' => self::CONTRASENA]);

        $respuesta->assertOk();
        $this->assertNotSame($idInicial, $respuesta->getCookie(config('session.cookie'))->getValue());
    }

    /**
     * El sexto intento se bloquea aunque la contraseña sea correcta: el limitador actúa antes
     * del controlador.
     */
    public function test_bloquea_el_sexto_intento_en_un_minuto(): void
    {
        $usuario = Usuario::factory()->create();

        for ($intento = 1; $intento <= 5; $intento++) {
            $this->postJson('/api/login', ['email' => $usuario->email, 'contrasena' => 'incorrecta'])
                ->assertUnprocessable();
        }

        $this->postJson('/api/login', ['email' => $usuario->email, 'contrasena' => self::CONTRASENA])
            ->assertTooManyRequests();
        $this->assertGuest();
    }

    /**
     * El bloqueo de un email no afecta a otros emails desde la misma IP (en las pruebas,
     * todas las peticiones salen de 127.0.0.1).
     */
    public function test_el_limite_de_intentos_es_por_email_e_ip(): void
    {
        $bloqueado = Usuario::factory()->create();
        $otro = Usuario::factory()->create();

        for ($intento = 1; $intento <= 6; $intento++) {
            $this->postJson('/api/login', ['email' => $bloqueado->email, 'contrasena' => 'incorrecta']);
        }

        $this->postJson('/api/login', ['email' => $bloqueado->email, 'contrasena' => 'incorrecta'])
            ->assertTooManyRequests();
        $this->postJson('/api/login', ['email' => $otro->email, 'contrasena' => 'incorrecta'])
            ->assertUnprocessable();
    }
}
