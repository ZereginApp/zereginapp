<?php

namespace Tests\Feature\Miembros;

use App\Models\HistorialAccion;
use App\Models\Inscripcion;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Services\Historial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Concerns\VariosNavegadores;
use Tests\TestCase;

/**
 * POST /api/admin/usuarios/{usuario}/reactivar (reactivarUsuario): fecha de baja, acceso,
 * historial, inscripciones y sesiones de antes de la baja, transacción, errores y acceso.
 */
class ReactivarUsuarioTest extends TestCase
{
    use RefreshDatabase, VariosNavegadores;

    private const MOTIVO = 'Vuelve a la cuadrilla.';

    private Usuario $administrador;

    private Usuario $deBaja;

    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');

        $this->travelTo(Carbon::parse('2027-08-05 10:00:00'));

        $this->administrador = Usuario::factory()->administrador()->create();
        $this->deBaja = Usuario::factory()->create(['fecha_baja' => '2027-07-01 12:00:00']);
    }

    public function test_vacia_la_fecha_de_baja(): void
    {
        $this->reactivar($this->deBaja)
            ->assertOk()
            ->assertJsonPath('data.id', $this->deBaja->id)
            ->assertJsonPath('data.fecha_baja', null);

        $this->assertDatabaseHas('usuarios', ['id' => $this->deBaja->id, 'fecha_baja' => null]);
    }

    public function test_el_miembro_vuelve_a_poder_iniciar_sesion(): void
    {
        $this->postJson('/api/login', ['email' => $this->deBaja->email, 'contrasena' => 'Demo2027!'])
            ->assertForbidden()
            ->assertJsonPath('codigo', 'usuario_de_baja');

        $this->reactivar($this->deBaja)->assertOk();

        /* iniciarSesion() comprueba que responde 200. */
        $this->iniciarSesion($this->deBaja);
    }

    /** Sin tarea y con el miembro como afectado, igual que baja_miembro. */
    public function test_registra_la_reactivacion_en_el_historial(): void
    {
        $this->reactivar($this->deBaja)->assertOk();

        $entrada = HistorialAccion::with('usuariosAfectados')->sole();
        $this->assertSame('reactivar_miembro', $entrada->tipo_accion->value);
        $this->assertSame($this->administrador->id, $entrada->admin_id);
        $this->assertSame(self::MOTIVO, $entrada->motivo);
        $this->assertNull($entrada->tarea_id);
        $this->assertSame([$this->deBaja->id], $entrada->usuariosAfectados->pluck('id')->all());
    }

    /** La baja y la reactivación por el API, una detrás de otra. */
    public function test_no_recupera_las_inscripciones_canceladas_por_la_baja(): void
    {
        $miembro = Usuario::factory()->create();
        $inicio = Carbon::parse('2027-08-06 18:00:00');
        $tarea = Tarea::factory()->create([
            'estado' => 'publicada',
            'inicio' => $inicio,
            'fin' => $inicio->copy()->addHours(2),
            'limite_inscripcion' => $inicio->copy()->subDay(),
            'limite_cancelacion' => $inicio->copy()->subHours(2),
        ]);
        $inscripcion = Inscripcion::factory()->para($tarea, $miembro)->create();

        $this->actingAs($this->administrador)
            ->postJson("/api/admin/usuarios/{$miembro->id}/baja", ['motivo' => 'Se va una temporada.'])
            ->assertOk();
        $this->reactivar($miembro)->assertOk();

        $this->assertDatabaseHas('inscripciones', ['id' => $inscripcion->id, 'estado' => 'cancelada']);
        $this->assertSame(
            ['baja_miembro', 'baja', 'reactivar_miembro'],
            HistorialAccion::orderBy('id')->get()->map(fn (HistorialAccion $entrada) => $entrada->tipo_accion->value)->all(),
        );
    }

    /**
     * Por esto la baja cierra todas las sesiones: si no, la cookie antigua volvería a servir al
     * reactivarlo, sin que el miembro hubiera iniciado sesión.
     */
    public function test_una_sesion_de_antes_de_la_baja_no_vuelve_a_servir(): void
    {
        /* Con el driver array, las sesiones no se guardan entre peticiones ni se distinguen
        por la cookie. */
        config(['session.driver' => 'database']);
        $miembro = Usuario::factory()->create();
        $sesionMiembro = $this->iniciarSesion($miembro);
        $sesionAdministrador = $this->iniciarSesion($this->administrador);

        $this->conSesion($sesionAdministrador)
            ->postJson("/api/admin/usuarios/{$miembro->id}/baja", ['motivo' => 'Se va una temporada.'])
            ->assertOk();
        $this->conSesion($sesionAdministrador)
            ->postJson("/api/admin/usuarios/{$miembro->id}/reactivar", ['motivo' => self::MOTIVO])
            ->assertOk();

        $this->conSesion($sesionMiembro)->getJson('/api/yo')->assertUnauthorized();
    }

    public function test_si_esta_activo_responde_422_sin_cambiar_nada(): void
    {
        $activo = Usuario::factory()->create();

        $this->reactivar($activo)
            ->assertUnprocessable()
            ->assertExactJson(['message' => 'El miembro no está dado de baja.', 'codigo' => 'usuario_activo']);

        $this->assertDatabaseCount('historial_acciones', 0);
    }

    /** El administrador de la sesión siempre está activo: no necesita un código propio. */
    public function test_el_propio_administrador_recibe_usuario_activo(): void
    {
        $this->reactivar($this->administrador)
            ->assertUnprocessable()
            ->assertJsonPath('codigo', 'usuario_activo');
    }

    /** El historial falla después de vaciar la fecha: si sigue de baja, la transacción lo ha deshecho. */
    public function test_si_algo_falla_sigue_de_baja(): void
    {
        $this->mock(Historial::class, fn (MockInterface $historial) => $historial
            ->shouldReceive('registrar')
            ->andThrow(new RuntimeException('Fallo simulado del historial.')));

        $this->reactivar($this->deBaja)->assertInternalServerError();

        $this->assertDatabaseHas('usuarios', ['id' => $this->deBaja->id, 'fecha_baja' => '2027-07-01 12:00:00']);
    }

    #[DataProvider('motivosNoValidos')]
    public function test_el_motivo_es_obligatorio(mixed $motivo): void
    {
        $datos = $motivo === 'ausente' ? [] : ['motivo' => $motivo];

        $this->actingAs($this->administrador)
            ->postJson("/api/admin/usuarios/{$this->deBaja->id}/reactivar", $datos)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['motivo']);

        $this->assertFalse($this->deBaja->fresh()->estaActivo());
    }

    /** @return array<string, array{mixed}> */
    public static function motivosNoValidos(): array
    {
        return [
            'ausente' => ['ausente'],
            'vacío' => [''],
            /* TrimStrings lo deja vacío y ConvertEmptyStringsToNull, en null. */
            'solo espacios' => ['   '],
            'de 1001 caracteres' => [Str::repeat('a', 1001)],
            'no es texto' => [['Vuelve a la cuadrilla.']],
        ];
    }

    public function test_un_id_que_no_existe_responde_404(): void
    {
        $this->actingAs($this->administrador)
            ->postJson('/api/admin/usuarios/9999/reactivar', ['motivo' => self::MOTIVO])
            ->assertNotFound()
            ->assertExactJson(['message' => 'No se ha encontrado el recurso.']);
    }

    public function test_un_miembro_recibe_403_y_no_cambia_nada(): void
    {
        $this->actingAs(Usuario::factory()->create())
            ->postJson("/api/admin/usuarios/{$this->deBaja->id}/reactivar", ['motivo' => self::MOTIVO])
            ->assertForbidden();

        $this->assertFalse($this->deBaja->fresh()->estaActivo());
    }

    /** El rol se comprueba antes de buscar el miembro: no revela qué ids existen. */
    public function test_un_miembro_recibe_403_tambien_con_un_id_que_no_existe(): void
    {
        $this->actingAs(Usuario::factory()->create())
            ->postJson('/api/admin/usuarios/9999/reactivar', ['motivo' => self::MOTIVO])
            ->assertForbidden();
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->postJson("/api/admin/usuarios/{$this->deBaja->id}/reactivar", ['motivo' => self::MOTIVO])
            ->assertUnauthorized();
    }

    private function reactivar(Usuario $usuario): TestResponse
    {
        return $this->actingAs($this->administrador)
            ->postJson("/api/admin/usuarios/{$usuario->id}/reactivar", ['motivo' => self::MOTIVO]);
    }
}
