<?php

namespace Tests\Feature\Miembros;

use App\Models\HistorialAccion;
use App\Models\Inscripcion;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Services\Historial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Concerns\VariosNavegadores;
use Tests\TestCase;

/**
 * POST /api/admin/usuarios/{usuario}/baja (darDeBajaUsuario): fecha de baja, inscripciones
 * canceladas, historial, transacción, sesiones, errores de operación y acceso.
 */
class DarDeBajaUsuarioTest extends TestCase
{
    use RefreshDatabase, VariosNavegadores;

    private const MOTIVO = 'Deja la cuadrilla a petición propia.';

    private Usuario $administrador;

    private Usuario $miembro;

    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');

        /* Hora exacta, sin microsegundos: la tarea que empieza «justo ahora» coincide al segundo
        con el now() del controlador. */
        $this->travelTo(Carbon::parse('2027-08-05 10:00:00'));

        $this->administrador = Usuario::factory()->administrador()->create();
        $this->miembro = Usuario::factory()->create();
    }

    public function test_rellena_la_fecha_de_baja_sin_borrar_al_usuario(): void
    {
        $this->darDeBaja($this->miembro)
            ->assertOk()
            ->assertJsonPath('data.id', $this->miembro->id)
            ->assertJsonPath('data.fecha_baja', '2027-08-05T10:00:00+02:00');

        $this->assertDatabaseHas('usuarios', ['id' => $this->miembro->id, 'fecha_baja' => '2027-08-05 10:00:00']);
    }

    /** en_espera_desde se vacía: la restricción CHECK de MySQL lo exige en una cancelada. */
    public function test_cancela_las_inscripciones_confirmadas_y_en_espera_de_tareas_futuras(): void
    {
        $confirmada = $this->inscripcion('2027-08-06 18:00:00');
        $enEspera = $this->inscripcion('2027-08-07 18:00:00', enEspera: true);

        $this->darDeBaja($this->miembro)->assertOk();

        foreach ([$confirmada, $enEspera] as $inscripcion) {
            $this->assertDatabaseHas('inscripciones', [
                'id' => $inscripcion->id,
                'estado' => 'cancelada',
                'cancelada_at' => '2027-08-05 10:00:00',
                'en_espera_desde' => null,
            ]);
        }
    }

    /**
     * Las tareas pasadas, la que está en curso y la que empieza en este mismo segundo ya han
     * empezado. Una inscripción ya cancelada conserva su fecha de cancelación.
     */
    public function test_no_toca_las_tareas_empezadas_ni_las_ya_canceladas(): void
    {
        $pasada = $this->inscripcion('2027-08-04 18:00:00');
        $enCurso = $this->inscripcion('2027-08-05 09:00:00');
        $justoAhora = $this->inscripcion('2027-08-05 10:00:00');
        $yaCancelada = Inscripcion::factory()
            ->para($this->tarea('2027-08-06 18:00:00'), $this->miembro)
            ->create(['estado' => 'cancelada', 'cancelada_at' => '2027-08-01 12:00:00']);

        $this->darDeBaja($this->miembro)->assertOk();

        foreach ([$pasada, $enCurso, $justoAhora] as $inscripcion) {
            $this->assertDatabaseHas('inscripciones', ['id' => $inscripcion->id, 'estado' => 'confirmada', 'cancelada_at' => null]);
        }
        $this->assertDatabaseHas('inscripciones', ['id' => $yaCancelada->id, 'cancelada_at' => '2027-08-01 12:00:00']);
        $this->assertDatabaseMissing('historial_acciones', ['tipo_accion' => 'baja']);
    }

    public function test_no_toca_las_inscripciones_de_otros_miembros(): void
    {
        $tarea = $this->tarea('2027-08-06 18:00:00');
        $deOtro = Inscripcion::factory()->para($tarea, Usuario::factory()->create())->create();
        Inscripcion::factory()->para($tarea, $this->miembro)->create();

        $this->darDeBaja($this->miembro)->assertOk();

        $this->assertDatabaseHas('inscripciones', ['id' => $deOtro->id, 'estado' => 'confirmada']);
    }

    /** Una entrada baja_miembro sin tarea, y una baja por cada tarea afectada. */
    public function test_registra_la_baja_y_cada_cancelacion_en_el_historial(): void
    {
        $primera = $this->inscripcion('2027-08-06 18:00:00');
        $segunda = $this->inscripcion('2027-08-07 18:00:00', enEspera: true);

        $this->darDeBaja($this->miembro)->assertOk();

        $entradas = HistorialAccion::with('usuariosAfectados')->orderBy('id')->get();
        $this->assertSame(
            [['baja_miembro', null], ['baja', $primera->tarea_id], ['baja', $segunda->tarea_id]],
            $entradas->map(fn (HistorialAccion $entrada) => [$entrada->tipo_accion->value, $entrada->tarea_id])->all(),
        );
        foreach ($entradas as $entrada) {
            $this->assertSame($this->administrador->id, $entrada->admin_id);
            $this->assertSame(self::MOTIVO, $entrada->motivo);
            $this->assertSame([$this->miembro->id], $entrada->usuariosAfectados->pluck('id')->all());
        }
    }

    /** En las dos tareas espera la misma persona. Como no se solapan, se promociona en las dos. */
    public function test_promociona_a_la_lista_de_espera_en_cada_plaza_que_libera(): void
    {
        $enEspera = Usuario::factory()->create();
        $promocionadas = [];
        foreach (['2027-08-06 18:00:00', '2027-08-07 18:00:00'] as $inicio) {
            $tarea = $this->inscripcion($inicio)->tarea;
            $tarea->update(['plazas_minimas' => 1, 'plazas_maximas' => 1]);
            $promocionadas[] = Inscripcion::factory()->para($tarea, $enEspera)->enEspera()->create();
        }

        $this->darDeBaja($this->miembro)->assertOk();

        foreach ($promocionadas as $inscripcion) {
            $this->assertDatabaseHas('inscripciones', ['id' => $inscripcion->id, 'estado' => 'confirmada', 'en_espera_desde' => null]);
        }
        /* La promoción no deja entradas: baja_miembro y una baja por tarea. */
        $this->assertDatabaseCount('historial_acciones', 3);
    }

    /** Al liberar la plaza de la primera, queda confirmado en ella; la segunda se solapa. */
    public function test_no_promociona_a_la_misma_persona_en_dos_tareas_que_se_solapan(): void
    {
        $enEspera = Usuario::factory()->create();
        $inscripciones = [];
        foreach (['2027-08-06 18:00:00', '2027-08-06 19:00:00'] as $inicio) {
            $tarea = $this->inscripcion($inicio)->tarea;
            $tarea->update(['plazas_minimas' => 1, 'plazas_maximas' => 1]);
            $inscripciones[] = Inscripcion::factory()->para($tarea, $enEspera)->enEspera()->create();
        }

        $this->darDeBaja($this->miembro)->assertOk();

        $this->assertSame(['confirmada', 'en_espera'], array_map(fn (Inscripcion $inscripcion) => $inscripcion->fresh()->estado->value, $inscripciones));
    }

    /** Ni si estaba en espera ni en las tareas empezadas, donde conserva su plaza. */
    public function test_no_promociona_si_no_libera_una_plaza_confirmada(): void
    {
        $esperando = [];
        foreach ([$this->inscripcion('2027-08-06 18:00:00', enEspera: true), $this->inscripcion('2027-07-01 10:00:00')] as $propia) {
            $esperando[] = Inscripcion::factory()->for($propia->tarea)->enEspera()->create();
        }

        $this->darDeBaja($this->miembro)->assertOk();

        foreach ($esperando as $inscripcion) {
            $this->assertDatabaseHas('inscripciones', ['id' => $inscripcion->id, 'estado' => 'en_espera']);
        }
    }

    public function test_sin_inscripciones_solo_registra_la_baja_del_miembro(): void
    {
        $this->darDeBaja($this->miembro)->assertOk();

        $this->assertDatabaseCount('historial_acciones', 1);
        $this->assertDatabaseHas('historial_acciones', ['tipo_accion' => 'baja_miembro', 'tarea_id' => null]);
    }

    /**
     * El historial falla después de rellenar la fecha, cancelar la inscripción y cerrar la
     * sesión: si todo sigue igual, es porque la transacción lo ha deshecho.
     */
    public function test_si_algo_falla_no_cambia_nada(): void
    {
        config(['session.driver' => 'database']);
        DB::table('sessions')->insert(['id' => 'movil', 'user_id' => $this->miembro->id, 'payload' => '', 'last_activity' => now()->timestamp]);
        $inscripcion = $this->inscripcion('2027-08-06 18:00:00');
        $this->mock(Historial::class, fn (MockInterface $historial) => $historial
            ->shouldReceive('registrar')
            ->andThrow(new RuntimeException('Fallo simulado del historial.')));

        $this->darDeBaja($this->miembro)->assertInternalServerError();

        $this->assertTrue($this->miembro->fresh()->estaActivo());
        $this->assertDatabaseHas('inscripciones', ['id' => $inscripcion->id, 'estado' => 'confirmada', 'cancelada_at' => null]);
        $this->assertDatabaseHas('sessions', ['id' => 'movil']);
    }

    /**
     * El miembro y el administrador, cada uno en su navegador. Sin sus filas en sessions, una
     * cookie antigua no vuelve a servir aunque el miembro se reactive.
     */
    public function test_cierra_las_sesiones_del_miembro(): void
    {
        /* Con el driver array, las sesiones no se guardan entre peticiones ni se distinguen
        por la cookie. */
        config(['session.driver' => 'database']);
        $sesionMiembro = $this->iniciarSesion($this->miembro);
        $this->conSesion($sesionMiembro)->getJson('/api/yo')->assertOk();

        $sesionAdministrador = $this->iniciarSesion($this->administrador);
        $this->conSesion($sesionAdministrador)
            ->postJson("/api/admin/usuarios/{$this->miembro->id}/baja", ['motivo' => self::MOTIVO])
            ->assertOk();

        $this->assertDatabaseMissing('sessions', ['user_id' => $this->miembro->id]);
        $this->conSesion($sesionMiembro)->getJson('/api/yo')->assertUnauthorized();
        $this->assertDatabaseHas('sessions', ['user_id' => $this->administrador->id]);
    }

    public function test_si_ya_estaba_de_baja_responde_422_sin_cambiar_nada(): void
    {
        $deBaja = Usuario::factory()->create(['fecha_baja' => '2027-07-01 12:00:00']);

        $this->darDeBaja($deBaja)
            ->assertUnprocessable()
            ->assertExactJson(['message' => 'El miembro ya está dado de baja.', 'codigo' => 'usuario_ya_de_baja']);

        $this->assertDatabaseHas('usuarios', ['id' => $deBaja->id, 'fecha_baja' => '2027-07-01 12:00:00']);
        $this->assertDatabaseCount('historial_acciones', 0);
    }

    public function test_un_administrador_no_puede_darse_de_baja_a_si_mismo(): void
    {
        $this->darDeBaja($this->administrador)
            ->assertUnprocessable()
            ->assertExactJson(['message' => 'No puedes dar de baja tu propia cuenta.', 'codigo' => 'accion_sobre_uno_mismo']);

        $this->assertTrue($this->administrador->fresh()->estaActivo());
        $this->assertDatabaseCount('historial_acciones', 0);
    }

    public function test_puede_dar_de_baja_a_otro_administrador(): void
    {
        $otro = Usuario::factory()->administrador()->create();

        $this->darDeBaja($otro)->assertOk();

        $this->assertFalse($otro->fresh()->estaActivo());
    }

    #[DataProvider('motivosNoValidos')]
    public function test_el_motivo_es_obligatorio(mixed $motivo): void
    {
        $datos = $motivo === 'ausente' ? [] : ['motivo' => $motivo];

        $this->actingAs($this->administrador)
            ->postJson("/api/admin/usuarios/{$this->miembro->id}/baja", $datos)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['motivo']);

        $this->assertTrue($this->miembro->fresh()->estaActivo());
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
            'no es texto' => [['Deja la cuadrilla.']],
        ];
    }

    public function test_acepta_un_motivo_de_1000_caracteres(): void
    {
        $this->actingAs($this->administrador)
            ->postJson("/api/admin/usuarios/{$this->miembro->id}/baja", ['motivo' => Str::repeat('a', 1000)])
            ->assertOk();
    }

    public function test_un_id_que_no_existe_responde_404(): void
    {
        $this->actingAs($this->administrador)
            ->postJson('/api/admin/usuarios/9999/baja', ['motivo' => self::MOTIVO])
            ->assertNotFound()
            ->assertExactJson(['message' => 'No se ha encontrado el recurso.']);
    }

    public function test_un_miembro_recibe_403_y_no_cambia_nada(): void
    {
        $otro = Usuario::factory()->create();

        $this->actingAs($this->miembro)
            ->postJson("/api/admin/usuarios/{$otro->id}/baja", ['motivo' => self::MOTIVO])
            ->assertForbidden();

        $this->assertTrue($otro->fresh()->estaActivo());
    }

    /** El rol se comprueba antes de buscar el miembro: no revela qué ids existen. */
    public function test_un_miembro_recibe_403_tambien_con_un_id_que_no_existe(): void
    {
        $this->actingAs($this->miembro)
            ->postJson('/api/admin/usuarios/9999/baja', ['motivo' => self::MOTIVO])
            ->assertForbidden();
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->postJson("/api/admin/usuarios/{$this->miembro->id}/baja", ['motivo' => self::MOTIVO])
            ->assertUnauthorized();
    }

    private function darDeBaja(Usuario $usuario): TestResponse
    {
        return $this->actingAs($this->administrador)
            ->postJson("/api/admin/usuarios/{$usuario->id}/baja", ['motivo' => self::MOTIVO]);
    }

    /** Tarea publicada de dos horas, con los límites antes del inicio, como exige MySQL. */
    private function tarea(string $inicio): Tarea
    {
        $inicio = Carbon::parse($inicio);

        return Tarea::factory()->create([
            'estado' => 'publicada',
            'inicio' => $inicio,
            'fin' => $inicio->copy()->addHours(2),
            'limite_inscripcion' => $inicio->copy()->subDay(),
            'limite_cancelacion' => $inicio->copy()->subHours(2),
        ]);
    }

    private function inscripcion(string $inicio, bool $enEspera = false): Inscripcion
    {
        $inscripcion = Inscripcion::factory()->para($this->tarea($inicio), $this->miembro);

        return ($enEspera ? $inscripcion->enEspera() : $inscripcion)->create();
    }
}
