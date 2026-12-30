<?php

namespace Tests\Feature\Inscripciones;

use App\Models\Inscripcion;
use App\Models\Tarea;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * GET /api/yo/inscripciones (listarMisInscripciones): esquema, orden, qué tareas salen, filtros y
 * acceso.
 */
class ListarMisInscripcionesTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $miembro;

    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');

        $this->travelTo(Carbon::parse('2027-08-05 12:00:00'));
        $this->miembro = Usuario::factory()->create();
    }

    public function test_devuelve_el_esquema_inscripcion_propia(): void
    {
        $tarea = $this->tarea('2027-08-06 22:30:00', ['titulo' => 'Barra de la txosna']);
        $inscripcion = $this->inscribir($tarea);

        $this->listar()->assertOk()->assertExactJson(['data' => [[
            'id' => $inscripcion->id,
            'tarea' => [
                'id' => $tarea->id,
                'titulo' => 'Barra de la txosna',
                'tipo_tarea' => ['id' => $tarea->tipoTarea->id, 'nombre' => $tarea->tipoTarea->nombre],
                'estado' => 'publicada',
                'inicio' => '2027-08-06T22:30:00+02:00',
                'fin' => '2027-08-07T00:30:00+02:00',
                'plazas_minimas' => 2,
                'plazas_maximas' => 8,
                'plazas_ocupadas' => 1,
                'plazas_disponibles' => 7,
                'admite_lista_espera' => true,
                'antiguedad_minima' => null,
                'categorias_permitidas' => [],
                'mi_inscripcion' => ['estado' => 'confirmada', 'posicion_espera' => null],
            ],
            'estado' => 'confirmada',
            'posicion_espera' => null,
            'limite_cancelacion' => '2027-08-06T20:30:00+02:00',
            'puede_cancelar' => true,
            'cancelada_at' => null,
            'es_responsable' => false,
        ]]]);
    }

    /** No por el orden en que se inscribió. Las que empiezan a la vez, por id de la tarea. */
    public function test_ordena_por_el_inicio_de_la_tarea(): void
    {
        $ultima = $this->tarea('2027-08-09 10:00:00');
        $empateA = $this->tarea('2027-08-07 10:00:00');
        $empateB = $this->tarea('2027-08-07 10:00:00');
        $pasada = $this->tarea('2027-08-01 10:00:00');
        foreach ([$empateB, $ultima, $pasada, $empateA] as $tarea) {
            $this->inscribir($tarea);
        }

        $this->assertTareas([$pasada, $empateA, $empateB, $ultima], $this->listar());
    }

    public function test_solo_devuelve_las_suyas(): void
    {
        $tarea = $this->tarea('2027-08-06 10:00:00');
        $propia = $this->inscribir($tarea);
        Inscripcion::factory()->for($tarea)->create();
        Inscripcion::factory()->for($this->tarea('2027-08-07 10:00:00'))->create();

        $this->listar()->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $propia->id);
    }

    /** Las mismas tareas que en el catálogo. */
    public function test_salen_las_de_tareas_canceladas_pero_no_las_de_borradores_ni_eliminadas(): void
    {
        $cancelada = $this->tarea('2027-08-06 10:00:00', ['estado' => 'cancelada']);
        $borrador = $this->tarea('2027-08-07 10:00:00', ['estado' => 'borrador']);
        $eliminada = $this->tarea('2027-08-08 10:00:00', ['estado' => 'cancelada']);
        $this->inscribir($cancelada, 'cancelada');
        $this->inscribir($borrador);
        $this->inscribir($eliminada, 'cancelada');
        $eliminada->delete();

        $this->assertTareas([$cancelada], $this->listar());
        $this->assertSame(
            $this->getJson('/api/tareas')->assertOk()->json('data.*.id'),
            $this->listar()->json('data.*.tarea.id'),
        );
    }

    /** Un administrador lo añadió al borrador: el miembro lo ve cuando deja de serlo. */
    #[DataProvider('finalesDelBorrador')]
    public function test_la_de_un_borrador_sale_al_publicarlo_o_cancelarlo(string $accion, array $datos, string $estado): void
    {
        $borrador = $this->tarea('2027-08-07 10:00:00', ['estado' => 'borrador']);
        $this->inscribir($borrador);
        $this->assertTareas([], $this->listar());

        $this->actingAs(Usuario::factory()->administrador()->create())
            ->postJson("/api/admin/tareas/{$borrador->id}/{$accion}", $datos)
            ->assertOk();

        $this->assertTareas([$borrador], $this->listar()->assertJsonPath('data.0.estado', $estado));
    }

    /** @return array<string, array{string, array<string, string>, string}> */
    public static function finalesDelBorrador(): array
    {
        return [
            'publicado' => ['publicar', [], 'confirmada'],
            'cancelado sin publicar' => ['cancelar', ['motivo' => 'Llueve.'], 'cancelada'],
        ];
    }

    #[DataProvider('estados')]
    public function test_filtra_por_estado(string $estado): void
    {
        $tareas = [];
        foreach (['confirmada' => '06', 'en_espera' => '07', 'cancelada' => '08'] as $cada => $dia) {
            $tareas[$cada] = $this->tarea("2027-08-{$dia} 10:00:00");
            $this->inscribir($tareas[$cada], $cada);
        }

        $this->assertTareas([$tareas[$estado]], $this->listar(['estado' => $estado]));
    }

    /** @return array<string, array{string}> */
    public static function estados(): array
    {
        return ['confirmada' => ['confirmada'], 'en espera' => ['en_espera'], 'cancelada' => ['cancelada']];
    }

    /** Son las 12:00: la que empieza a las 12:00 ya ha empezado. */
    #[DataProvider('valoresDeFuturas')]
    public function test_filtra_las_que_aun_no_han_empezado(string $valor, bool $filtra): void
    {
        $empiezaAhora = $this->tarea('2027-08-05 12:00:00');
        $empiezaEnseguida = $this->tarea('2027-08-05 12:00:01');
        $this->inscribir($empiezaAhora);
        $this->inscribir($empiezaEnseguida);

        $this->assertTareas(
            $filtra ? [$empiezaEnseguida] : [$empiezaAhora, $empiezaEnseguida],
            $this->listar(['futuras' => $valor]),
        );
    }

    /** @return array<string, array{string, bool}> */
    public static function valoresDeFuturas(): array
    {
        return [
            'true' => ['true', true],
            '1' => ['1', true],
            'false no filtra' => ['false', false],
            '0 no filtra' => ['0', false],
            'vacío no filtra' => ['', false],
        ];
    }

    public function test_los_filtros_se_combinan(): void
    {
        $futura = $this->tarea('2027-08-06 10:00:00');
        $this->inscribir($futura);
        $this->inscribir($this->tarea('2027-08-07 10:00:00'), 'cancelada');
        $this->inscribir($this->tarea('2027-08-01 10:00:00'));

        $this->assertTareas([$futura], $this->listar(['estado' => 'confirmada', 'futuras' => 'true']));
    }

    #[DataProvider('filtrosNoValidos')]
    public function test_un_filtro_no_valido_responde_422(string $filtro, string $valor): void
    {
        $this->listar([$filtro => $valor])->assertUnprocessable()->assertOnlyJsonValidationErrors($filtro);
    }

    /** @return array<string, array{string, string}> */
    public static function filtrosNoValidos(): array
    {
        return [
            'estado que no existe' => ['estado', 'pendiente'],
            'estado de tarea' => ['estado', 'publicada'],
            'futuras no booleano' => ['futuras', 'quizas'],
        ];
    }

    /** El límite es a las 12:00:00, el instante exacto todavía vale. */
    #[DataProvider('cancelables')]
    public function test_puede_cancelar_solo_si_esta_activa_y_en_plazo(string $estado, string $limite, bool $puede): void
    {
        $this->inscribir($this->tarea('2027-08-06 10:00:00', ['limite_cancelacion' => $limite]), $estado);

        $this->listar()->assertOk()->assertJsonPath('data.0.puede_cancelar', $puede);
    }

    /** @return array<string, array{string, string, bool}> */
    public static function cancelables(): array
    {
        return [
            'confirmada en el límite' => ['confirmada', '2027-08-05 12:00:00', true],
            'en espera en el límite' => ['en_espera', '2027-08-05 12:00:00', true],
            'confirmada fuera de plazo' => ['confirmada', '2027-08-05 11:59:59', false],
            'en espera fuera de plazo' => ['en_espera', '2027-08-05 11:59:59', false],
            'cancelada en plazo' => ['cancelada', '2027-08-06 08:00:00', false],
        ];
    }

    public function test_la_posicion_en_espera_es_la_misma_que_en_el_catalogo(): void
    {
        foreach (['2027-08-06 10:00:00' => 2, '2027-08-07 10:00:00' => 0] as $inicio => $delante) {
            $tarea = $this->tarea($inicio);
            Inscripcion::factory()->count($delante)->for($tarea)->enEspera()->create(['en_espera_desde' => now()->subDay()]);
            $this->inscribir($tarea, 'en_espera');
        }

        $posiciones = $this->listar()->assertOk()->json('data.*.posicion_espera');

        $this->assertSame([3, 1], $posiciones);
        $this->assertSame($posiciones, $this->getJson('/api/tareas')->assertOk()->json('data.*.mi_inscripcion.posicion_espera'));
    }

    public function test_sin_inscripciones_devuelve_una_lista_vacia(): void
    {
        $this->tarea('2027-08-06 10:00:00');

        $this->listar()->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_el_numero_de_consultas_no_depende_de_las_inscripciones(): void
    {
        $this->inscribir($this->tarea('2027-08-06 10:00:00'));
        $conUna = $this->consultasAlListar();

        foreach (['07', '08', '09'] as $dia) {
            $tarea = $this->tarea("2027-08-{$dia} 10:00:00");
            $tarea->categoriasPermitidas()->attach($this->miembro->categoria_id);
            $this->inscribir($tarea);
        }

        $this->assertSame($conUna, $this->consultasAlListar());
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->getJson('/api/yo/inscripciones')->assertUnauthorized();
    }

    /** @param  array<string, string>  $filtros */
    private function listar(array $filtros = []): TestResponse
    {
        return $this->actingAs($this->miembro)->getJson('/api/yo/inscripciones?'.http_build_query($filtros));
    }

    /** @param  list<Tarea>  $tareas  En el orden esperado. */
    private function assertTareas(array $tareas, TestResponse $respuesta): void
    {
        $respuesta->assertOk();
        $this->assertSame(array_column($tareas, 'id'), $respuesta->json('data.*.tarea.id'));
    }

    /**
     * Publicada, de dos horas y con el plazo de cancelación hasta dos horas antes.
     *
     * @param  array<string, mixed>  $datos
     */
    private function tarea(string $inicio, array $datos = []): Tarea
    {
        $inicio = Carbon::parse($inicio);

        return Tarea::factory()->create([
            'estado' => 'publicada',
            'inicio' => $inicio,
            'fin' => $inicio->copy()->addHours(2),
            'limite_inscripcion' => $inicio->copy()->subDay(),
            'limite_cancelacion' => $inicio->copy()->subHours(2),
            ...$datos,
        ]);
    }

    private function inscribir(Tarea $tarea, string $estado = 'confirmada'): Inscripcion
    {
        $inscripcion = Inscripcion::factory()->para($tarea, $this->miembro);

        return match ($estado) {
            'confirmada' => $inscripcion->create(),
            'en_espera' => $inscripcion->enEspera()->create(),
            'cancelada' => $inscripcion->cancelada()->create(),
        };
    }

    private function consultasAlListar(): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->listar()->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }
}
