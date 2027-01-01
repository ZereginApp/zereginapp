<?php

namespace Tests\Feature\Participantes;

use App\Models\HistorialAccion;
use App\Models\Inscripcion;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Services\Historial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/**
 * POST /api/admin/tareas/{tarea}/participantes/{usuario}/mover (moverParticipante): las dos
 * inscripciones, el solapamiento, la promoción en el origen, los avisos y errores del destino, el
 * historial, la validación y el acceso. Cada regla confirmable se prueba en AnadirParticipanteTest.
 */
class MoverParticipanteTest extends TestCase
{
    use RefreshDatabase;

    private const string MOTIVO = 'Falta gente en la cocina.';

    private Usuario $administrador;

    private Usuario $miembro;

    private Tarea $origen;

    private Tarea $destino;

    /** El origen está lleno: el miembro, otro confirmado y uno en espera. El destino, vacío. */
    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');

        $this->travelTo(Carbon::parse('2027-07-01 12:00:00'));
        $this->administrador = Usuario::factory()->administrador()->create();
        $this->miembro = Usuario::factory()->create(['nombre' => 'Ane', 'apellidos' => 'Ruiz', 'anio_ingreso' => 2020]);
        $this->origen = $this->publicada('2027-08-05 10:00:00');
        $this->destino = $this->publicada('2027-08-06 10:00:00');
        Inscripcion::factory()->for($this->origen)->create();
    }

    public function test_mueve_al_confirmado_y_devuelve_la_inscripcion_de_destino(): void
    {
        $anterior = $this->inscribir();

        $respuesta = $this->mover()->assertOk();

        $nueva = $this->destino->inscripciones()->sole();
        $respuesta->assertExactJson(['data' => [
            'inscripcion_id' => $nueva->id,
            'usuario' => [
                'id' => $this->miembro->id,
                'nombre' => 'Ane',
                'apellidos' => 'Ruiz',
                'categoria' => ['id' => $this->miembro->categoria_id, 'nombre' => $this->miembro->categoria->nombre],
                'antiguedad' => 7,
            ],
            'estado' => 'confirmada',
            'origen' => 'admin',
            'posicion_espera' => null,
            'created_at' => '2027-07-01T12:00:00+02:00',
        ]]);
        $this->assertDatabaseHas('inscripciones', ['id' => $nueva->id, 'usuario_id' => $this->miembro->id, 'creada_por_id' => $this->administrador->id]);
        $this->assertDatabaseHas('inscripciones', ['id' => $anterior->id, 'estado' => 'cancelada', 'cancelada_at' => '2027-07-01 12:00:00']);
    }

    /** También con promoción: esa no es una acción del administrador. */
    public function test_registra_una_sola_entrada_con_las_dos_tareas(): void
    {
        $this->inscribir();
        $this->esperar($this->origen);

        $this->mover()->assertOk();

        $entrada = HistorialAccion::query()->sole();
        $this->assertSame('mover', $entrada->tipo_accion->value);
        $this->assertSame(self::MOTIVO, $entrada->motivo);
        $this->assertSame($this->administrador->id, $entrada->admin_id);
        $this->assertSame([$this->origen->id, $this->destino->id], [$entrada->tarea_id, $entrada->tarea_destino_id]);
        $this->assertSame([$this->miembro->id], $entrada->usuariosAfectados->modelKeys());
    }

    public function test_el_solapamiento_con_la_tarea_de_origen_no_cuenta(): void
    {
        $this->inscribir();
        $this->destino = $this->publicada('2027-08-05 11:00:00');

        $this->mover()->assertOk()->assertJsonPath('data.estado', 'confirmada');
    }

    public function test_el_solapamiento_con_una_tercera_tarea_si_cuenta(): void
    {
        $this->inscribir();
        Inscripcion::factory()->para($this->publicada('2027-08-06 11:00:00'), $this->miembro)->create();

        $this->mover()
            ->assertConflict()
            ->assertJsonPath('avisos.*.codigo', ['solapamiento'])
            ->assertJsonPath('avisos.0.usuario_id', $this->miembro->id);
        $this->mover(['confirmar' => true])->assertOk()->assertJsonPath('data.estado', 'confirmada');
    }

    public function test_la_plaza_de_origen_pasa_a_la_lista_de_espera(): void
    {
        $this->inscribir();
        $primera = $this->esperar($this->origen);
        $segunda = $this->esperar($this->origen);

        $this->mover()->assertOk();

        $this->assertDatabaseHas('inscripciones', ['id' => $primera->id, 'estado' => 'confirmada']);
        $this->assertDatabaseHas('inscripciones', ['id' => $segunda->id, 'estado' => 'en_espera']);
    }

    /** Estaba en espera: no libera ninguna plaza. */
    public function test_mover_a_quien_esta_en_espera_no_promociona_a_nadie(): void
    {
        Inscripcion::factory()->for($this->origen)->create();
        $propia = $this->inscribir('en_espera');
        $otra = $this->esperar($this->origen);

        $this->mover()->assertOk()->assertJsonPath('data.estado', 'confirmada');

        $this->assertDatabaseHas('inscripciones', ['id' => $propia->id, 'estado' => 'cancelada', 'en_espera_desde' => null]);
        $this->assertDatabaseHas('inscripciones', ['id' => $otra->id, 'estado' => 'en_espera']);
    }

    /** Un confirmado puede acabar en espera, sin aviso. */
    public function test_con_el_destino_lleno_queda_al_final_de_su_lista_de_espera(): void
    {
        $this->inscribir();
        $promocionada = $this->esperar($this->origen);
        $this->llenarDestino();
        $this->esperar($this->destino);

        $this->mover()
            ->assertOk()
            ->assertJsonPath('data.estado', 'en_espera')
            ->assertJsonPath('data.posicion_espera', 2);

        $this->assertSame(2, $this->destino->inscripciones()->where('estado', 'confirmada')->count());
        $this->assertDatabaseHas('inscripciones', ['id' => $promocionada->id, 'estado' => 'confirmada']);
    }

    public function test_reactiva_la_inscripcion_cancelada_en_el_destino(): void
    {
        $this->inscribir();
        $anterior = Inscripcion::factory()->para($this->destino, $this->miembro)->cancelada()->create(['created_at' => '2027-06-01 10:00:00']);

        $this->mover()->assertOk()->assertJsonPath('data.inscripcion_id', $anterior->id);

        $this->assertSame(2, $this->miembro->inscripciones()->count());
        $this->assertDatabaseHas('inscripciones', ['id' => $anterior->id, 'estado' => 'confirmada', 'origen' => 'admin', 'created_at' => '2027-07-01 12:00:00']);
    }

    /** La cancelación y la promoción ya se habían hecho: se deshacen. */
    public function test_un_409_no_cambia_nada_y_con_confirmar_lo_mueve(): void
    {
        $this->inscribir();
        $this->esperar($this->origen);
        $this->destino->update(['antiguedad_minima' => 20]);
        $antes = $this->inscripciones();

        $this->mover()->assertConflict()->assertJsonPath('avisos.*.codigo', ['antiguedad_insuficiente']);
        $this->assertSame($antes, $this->inscripciones());
        $this->assertDatabaseCount('historial_acciones', 0);

        $this->mover(['confirmar' => true])->assertOk();
        $this->assertDatabaseCount('historial_acciones', 1);
    }

    /** Además incumple la antigüedad: el error va antes que el aviso, y confirmar no lo cambia. */
    #[DataProvider('rechazos')]
    public function test_lo_que_no_se_puede_saltar_responde_422_y_no_cambia_nada(string $codigo, string $caso, bool $confirmar): void
    {
        $this->destino->update(['antiguedad_minima' => 20]);
        if ($caso !== 'no inscrito' && $caso !== 'canceló') {
            $this->inscribir();
            $this->esperar($this->origen);
        }
        match ($caso) {
            'no inscrito' => null,
            'canceló' => $this->inscribir('cancelada'),
            'destino cancelado' => $this->destino->update(['estado' => 'cancelada']),
            'confirmado en el destino' => $this->inscribir('confirmada', $this->destino),
            'en espera en el destino' => $this->inscribir('en_espera', $this->destino),
            'de baja' => $this->miembro->update(['fecha_baja' => now()]),
            'destino lleno' => $this->llenarDestino(['admite_lista_espera' => false]),
        };
        $antes = $this->inscripciones();

        $this->mover(['confirmar' => $confirmar])
            ->assertUnprocessable()
            ->assertJsonPath('codigo', $codigo)
            ->assertJsonMissingPath('avisos');

        $this->assertSame($antes, $this->inscripciones());
        $this->assertDatabaseCount('historial_acciones', 0);
    }

    /** @return iterable<string, array{string, string, bool}> */
    public static function rechazos(): iterable
    {
        $casos = [
            'no inscrito' => 'no_es_participante',
            'canceló' => 'no_es_participante',
            'destino cancelado' => 'tarea_cancelada',
            'confirmado en el destino' => 'ya_es_participante',
            'en espera en el destino' => 'ya_es_participante',
            'de baja' => 'miembro_de_baja',
            'destino lleno' => 'cupo_completo',
        ];

        foreach ($casos as $caso => $codigo) {
            yield "{$caso}, sin confirmar" => [$codigo, $caso, false];
            yield "{$caso}, confirmando" => [$codigo, $caso, true];
        }
    }

    /** El historial falla cuando ya se han cambiado las dos inscripciones y la promocionada. */
    public function test_si_falla_el_historial_no_cambia_nada(): void
    {
        $this->inscribir();
        $this->esperar($this->origen);
        $antes = $this->inscripciones();
        $this->mock(Historial::class, fn (MockInterface $historial) => $historial
            ->shouldReceive('registrar')
            ->once()
            ->andThrow(new RuntimeException('Fallo simulado del historial.')));

        $this->mover()->assertInternalServerError();

        $this->assertSame($antes, $this->inscripciones());
    }

    public function test_la_tarea_de_destino_debe_ser_otra(): void
    {
        $this->inscribir();

        $this->mover(['tarea_destino_id' => $this->origen->id])
            ->assertUnprocessable()
            ->assertJsonPath('errors.tarea_destino_id', ['La tarea de destino debe ser distinta de la de origen.']);
    }

    public function test_una_tarea_de_destino_eliminada_responde_422(): void
    {
        $this->inscribir();
        $this->destino->delete();

        $this->mover()->assertUnprocessable()->assertOnlyJsonValidationErrors('tarea_destino_id');
    }

    /** @param  array<string, mixed>  $datos */
    #[DataProvider('datosNoValidos')]
    public function test_los_datos_no_validos_responden_422(string $campo, array $datos): void
    {
        $this->inscribir();

        $this->mover($datos)->assertUnprocessable()->assertOnlyJsonValidationErrors($campo);
    }

    /** @return array<string, array{string, array<string, mixed>}> */
    public static function datosNoValidos(): array
    {
        return [
            'sin destino' => ['tarea_destino_id', ['tarea_destino_id' => null]],
            'destino que no existe' => ['tarea_destino_id', ['tarea_destino_id' => 9999]],
            'destino no numérico' => ['tarea_destino_id', ['tarea_destino_id' => 'barra']],
            'sin motivo' => ['motivo', ['motivo' => null]],
            'confirmar no booleano' => ['confirmar', ['confirmar' => 'quizas']],
        ];
    }

    public function test_un_origen_eliminado_o_un_miembro_que_no_existe_responden_404(): void
    {
        $datos = ['tarea_destino_id' => $this->destino->id, 'motivo' => self::MOTIVO];
        $this->actingAs($this->administrador);

        $this->postJson("/api/admin/tareas/{$this->origen->id}/participantes/9999/mover", $datos)->assertNotFound();

        $this->origen->delete();
        $this->postJson($this->ruta(), $datos)->assertNotFound();
    }

    public function test_un_miembro_recibe_403(): void
    {
        $this->inscribir();

        $this->actingAs($this->miembro)
            ->postJson($this->ruta(), ['tarea_destino_id' => $this->destino->id, 'motivo' => self::MOTIVO])
            ->assertForbidden();
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->postJson($this->ruta())->assertUnauthorized();
    }

    /** @param  array<string, mixed>  $datos */
    private function mover(array $datos = []): TestResponse
    {
        return $this->actingAs($this->administrador)
            ->postJson($this->ruta(), ['tarea_destino_id' => $this->destino->id, 'motivo' => self::MOTIVO, ...$datos]);
    }

    private function ruta(): string
    {
        return "/api/admin/tareas/{$this->origen->id}/participantes/{$this->miembro->id}/mover";
    }

    /** De dos horas y con dos plazas. */
    private function publicada(string $inicio): Tarea
    {
        $inicio = Carbon::parse($inicio);

        return Tarea::factory()->create([
            'estado' => 'publicada',
            'inicio' => $inicio,
            'fin' => $inicio->copy()->addHours(2),
            'limite_inscripcion' => $inicio->copy()->subDay(),
            'limite_cancelacion' => $inicio->copy()->subDay(),
            'plazas_minimas' => 1,
            'plazas_maximas' => 2,
        ]);
    }

    /** Al miembro, en el origen si no se indica otra tarea. */
    private function inscribir(string $estado = 'confirmada', ?Tarea $tarea = null): Inscripcion
    {
        $inscripcion = Inscripcion::factory()->para($tarea ?? $this->origen, $this->miembro);

        return match ($estado) {
            'confirmada' => $inscripcion->create(),
            'en_espera' => $inscripcion->enEspera()->create(),
            'cancelada' => $inscripcion->cancelada()->create(),
        };
    }

    /** Otro miembro, en la lista de espera. */
    private function esperar(Tarea $tarea): Inscripcion
    {
        return Inscripcion::factory()->for($tarea)->enEspera()->create();
    }

    /** @param  array<string, mixed>  $datos */
    private function llenarDestino(array $datos = []): void
    {
        $this->destino->update($datos);
        Inscripcion::factory()->count(2)->for($this->destino)->create();
    }

    /** @return list<array<string, mixed>> */
    private function inscripciones(): array
    {
        return Inscripcion::query()->orderBy('id')->get()->toArray();
    }
}
