<?php

namespace Tests\Feature\Participantes;

use App\Models\Categoria;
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
 * POST /api/admin/tareas/{tarea}/participantes (anadirParticipante): alta, avisos y confirmación,
 * reglas que no se pueden saltar, lista de espera, reactivación, historial, validación y acceso. Los
 * límites de cada regla se prueban en tests/Unit/Reglas.
 */
class AnadirParticipanteTest extends TestCase
{
    use RefreshDatabase;

    private const string MOTIVO = 'Falta gente en la barra.';

    private Usuario $administrador;

    private Usuario $miembro;

    private Tarea $tarea;

    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');

        $this->travelTo(Carbon::parse('2027-07-01 12:00:00'));
        $this->administrador = Usuario::factory()->administrador()->create(['anio_ingreso' => 2010]);
        $this->miembro = Usuario::factory()->create(['nombre' => 'Ane', 'apellidos' => 'Ruiz', 'anio_ingreso' => 2020]);
        $this->tarea = $this->publicada();
    }

    public function test_anade_al_miembro_y_devuelve_el_esquema_participante(): void
    {
        $respuesta = $this->anadir()->assertCreated();

        $inscripcion = Inscripcion::sole();
        $respuesta->assertExactJson(['data' => [
            'inscripcion_id' => $inscripcion->id,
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
        $this->assertDatabaseHas('inscripciones', [
            'tarea_id' => $this->tarea->id,
            'usuario_id' => $this->miembro->id,
            'origen' => 'admin',
            'creada_por_id' => $this->administrador->id,
        ]);
    }

    public function test_registra_una_entrada_en_el_historial(): void
    {
        $this->anadir()->assertCreated();

        $this->assertEntradaAnadir($this->miembro);
    }

    public function test_el_409_lleva_todos_los_avisos_con_el_miembro(): void
    {
        $this->tarea->update(['antiguedad_minima' => 20, 'limite_inscripcion' => '2027-06-30 12:00:00']);

        $this->anadir()->assertConflict()->assertExactJson([
            'message' => 'La acción incumple reglas de inscripción. Confírmala para continuar.',
            'avisos' => [
                ['codigo' => 'fuera_de_plazo', 'mensaje' => 'Ha vencido el plazo de inscripción.', 'usuario_id' => $this->miembro->id],
                ['codigo' => 'antiguedad_insuficiente', 'mensaje' => 'La tarea exige una antigüedad mínima de 20 años.', 'usuario_id' => $this->miembro->id],
            ],
        ]);
    }

    /** confirmar: false es lo mismo que no enviarlo. */
    #[DataProvider('reglasConfirmables')]
    public function test_avisa_sin_guardar_nada_y_con_confirmar_lo_anade(string $codigo): void
    {
        $this->incumplir($codigo);
        $antes = Inscripcion::count();

        foreach ([[], ['confirmar' => false]] as $sinConfirmar) {
            $this->anadir($sinConfirmar)
                ->assertConflict()
                ->assertJsonPath('avisos.*.codigo', [$codigo]);
        }
        $this->assertSame($antes, Inscripcion::count());
        $this->assertDatabaseCount('historial_acciones', 0);

        $this->anadir(['confirmar' => true])->assertCreated()->assertJsonPath('data.estado', 'confirmada');
        $this->assertEntradaAnadir($this->miembro);
    }

    /** @return array<string, array{string}> */
    public static function reglasConfirmables(): array
    {
        return [
            'borrador' => ['tarea_no_publicada'],
            'plazo' => ['fuera_de_plazo'],
            'antigüedad' => ['antiguedad_insuficiente'],
            'categoría' => ['categoria_no_permitida'],
            'solapamiento' => ['solapamiento'],
        ];
    }

    /** Además incumple la antigüedad: el error va antes que el aviso, y confirmar no lo cambia. */
    #[DataProvider('rechazos')]
    public function test_lo_que_no_se_puede_saltar_responde_422_y_no_cambia_nada(string $codigo, string $caso, bool $confirmar): void
    {
        $this->tarea->update(['antiguedad_minima' => 20]);
        match ($caso) {
            'cancelada' => $this->tarea->update(['estado' => 'cancelada']),
            'confirmado' => Inscripcion::factory()->para($this->tarea, $this->miembro)->create(),
            'en espera' => Inscripcion::factory()->para($this->tarea, $this->miembro)->enEspera()->create(),
            'de baja' => $this->miembro->update(['fecha_baja' => now()]),
            'llena' => $this->llenar(['admite_lista_espera' => false]),
        };
        $antes = Inscripcion::query()->orderBy('id')->get()->toArray();

        $this->anadir(['confirmar' => $confirmar])
            ->assertUnprocessable()
            ->assertJsonPath('codigo', $codigo)
            ->assertJsonMissingPath('avisos');

        $this->assertSame($antes, Inscripcion::query()->orderBy('id')->get()->toArray());
        $this->assertDatabaseCount('historial_acciones', 0);
    }

    /** @return iterable<string, array{string, string, bool}> */
    public static function rechazos(): iterable
    {
        $casos = [
            'cancelada' => 'tarea_cancelada',
            'confirmado' => 'ya_es_participante',
            'en espera' => 'ya_es_participante',
            'de baja' => 'miembro_de_baja',
            'llena' => 'cupo_completo',
        ];

        foreach ($casos as $caso => $codigo) {
            yield "{$caso}, sin confirmar" => [$codigo, $caso, false];
            yield "{$caso}, confirmando" => [$codigo, $caso, true];
        }
    }

    public function test_sin_plazas_queda_al_final_de_la_lista_de_espera(): void
    {
        $this->llenar();
        Inscripcion::factory()->for($this->tarea)->enEspera()->create(['en_espera_desde' => now()->subDay()]);

        $this->anadir()
            ->assertCreated()
            ->assertJsonPath('data.estado', 'en_espera')
            ->assertJsonPath('data.posicion_espera', 2);

        $this->assertSame(2, $this->tarea->inscripciones()->where('estado', 'confirmada')->count());
        $this->assertEntradaAnadir($this->miembro);
    }

    /** La anterior la creó el propio miembro: pasa a ser del administrador y con la fecha actual. */
    public function test_reactiva_la_inscripcion_cancelada_en_lugar_de_crear_otra(): void
    {
        $anterior = Inscripcion::factory()->para($this->tarea, $this->miembro)->cancelada()->create(['created_at' => '2027-06-01 10:00:00']);

        $this->anadir()
            ->assertCreated()
            ->assertJsonPath('data.inscripcion_id', $anterior->id)
            ->assertJsonPath('data.estado', 'confirmada');

        $this->assertDatabaseCount('inscripciones', 1);
        $this->assertDatabaseHas('inscripciones', [
            'id' => $anterior->id,
            'origen' => 'admin',
            'creada_por_id' => $this->administrador->id,
            'cancelada_at' => null,
            'created_at' => '2027-07-01 12:00:00',
        ]);
    }

    public function test_un_administrador_puede_anadirse_a_si_mismo_saltandose_reglas(): void
    {
        $this->tarea->update(['antiguedad_minima' => 50]);
        $datos = ['usuario_id' => $this->administrador->id];

        $this->anadir($datos)->assertConflict()->assertJsonPath('avisos.0.usuario_id', $this->administrador->id);
        $this->anadir([...$datos, 'confirmar' => true])->assertCreated()->assertJsonPath('data.origen', 'admin');

        $this->assertEntradaAnadir($this->administrador);
    }

    /** El historial falla después de crear la inscripción. */
    public function test_si_falla_el_historial_no_queda_la_inscripcion(): void
    {
        $this->mock(Historial::class, fn (MockInterface $historial) => $historial
            ->shouldReceive('registrar')
            ->once()
            ->andThrow(new RuntimeException('Fallo simulado del historial.')));

        $this->anadir()->assertInternalServerError();

        $this->assertDatabaseCount('inscripciones', 0);
    }

    /** @param  array<string, mixed>  $datos */
    #[DataProvider('datosNoValidos')]
    public function test_los_datos_no_validos_responden_422(string $campo, array $datos): void
    {
        $this->anadir($datos)->assertUnprocessable()->assertOnlyJsonValidationErrors($campo);

        $this->assertDatabaseCount('inscripciones', 0);
    }

    /** @return array<string, array{string, array<string, mixed>}> */
    public static function datosNoValidos(): array
    {
        return [
            'sin miembro' => ['usuario_id', ['usuario_id' => null]],
            'miembro que no existe' => ['usuario_id', ['usuario_id' => 9999]],
            'miembro no numérico' => ['usuario_id', ['usuario_id' => 'ane']],
            'sin motivo' => ['motivo', ['motivo' => null]],
            'motivo de solo espacios' => ['motivo', ['motivo' => '   ']],
            'motivo demasiado largo' => ['motivo', ['motivo' => str_repeat('a', 1001)]],
            'confirmar no booleano' => ['confirmar', ['confirmar' => 'quizas']],
        ];
    }

    public function test_una_tarea_eliminada_responde_404(): void
    {
        $this->tarea->delete();

        $this->anadir()->assertNotFound()->assertExactJson(['message' => 'No se ha encontrado el recurso.']);
    }

    public function test_un_miembro_recibe_403(): void
    {
        $this->actingAs($this->miembro)
            ->postJson($this->ruta(), ['usuario_id' => $this->miembro->id, 'motivo' => self::MOTIVO])
            ->assertForbidden();

        $this->assertDatabaseCount('inscripciones', 0);
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->postJson($this->ruta())->assertUnauthorized();
    }

    /** @param  array<string, mixed>  $datos */
    private function anadir(array $datos = []): TestResponse
    {
        return $this->actingAs($this->administrador)
            ->postJson($this->ruta(), ['usuario_id' => $this->miembro->id, 'motivo' => self::MOTIVO, ...$datos]);
    }

    private function ruta(): string
    {
        return "/api/admin/tareas/{$this->tarea->id}/participantes";
    }

    private function publicada(): Tarea
    {
        return Tarea::factory()->create([
            'estado' => 'publicada',
            'inicio' => Carbon::parse('2027-08-05 10:00:00'),
            'fin' => Carbon::parse('2027-08-05 12:00:00'),
            'limite_inscripcion' => Carbon::parse('2027-08-04 10:00:00'),
            'limite_cancelacion' => Carbon::parse('2027-08-04 10:00:00'),
            'plazas_minimas' => 1,
            'plazas_maximas' => 2,
        ]);
    }

    /** Deja al miembro incumpliendo solo esa regla. */
    private function incumplir(string $codigo): void
    {
        match ($codigo) {
            'tarea_no_publicada' => $this->tarea->update(['estado' => 'borrador']),
            'fuera_de_plazo' => $this->tarea->update(['limite_inscripcion' => '2027-06-30 12:00:00']),
            'antiguedad_insuficiente' => $this->tarea->update(['antiguedad_minima' => 20]),
            'categoria_no_permitida' => $this->tarea->categoriasPermitidas()->attach(Categoria::factory()->create()),
            'solapamiento' => Inscripcion::factory()->para($this->publicada(), $this->miembro)->create(),
        };
    }

    /** @param  array<string, mixed>  $datos */
    private function llenar(array $datos = []): void
    {
        $this->tarea->update($datos);
        Inscripcion::factory()->count(2)->for($this->tarea)->create();
    }

    /** Una sola entrada, con el motivo, la tarea y el miembro como único afectado. */
    private function assertEntradaAnadir(Usuario $afectado): void
    {
        $entrada = HistorialAccion::query()->sole();

        $this->assertSame('anadir', $entrada->tipo_accion->value);
        $this->assertSame(self::MOTIVO, $entrada->motivo);
        $this->assertSame($this->administrador->id, $entrada->admin_id);
        $this->assertSame($this->tarea->id, $entrada->tarea_id);
        $this->assertNull($entrada->tarea_destino_id);
        $this->assertSame([$afectado->id], $entrada->usuariosAfectados->modelKeys());
    }
}
