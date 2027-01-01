<?php

namespace Tests\Feature\Cobertura;

use App\Models\Inscripcion;
use App\Models\Tarea;
use App\Models\TipoTarea;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * GET /api/admin/cobertura (obtenerCobertura): esquema, qué tareas salen, cálculo, orden, filtros y
 * acceso.
 */
class ObtenerCoberturaTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $administrador;

    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');

        $this->travelTo(Carbon::parse('2027-08-05 12:00:00'));
        $this->administrador = Usuario::factory()->administrador()->create();
    }

    /** El administrador está inscrito, pero mi_inscripcion es null, como en su listado de tareas. */
    public function test_devuelve_el_esquema_cobertura(): void
    {
        $tarea = $this->publicada('2027-08-05 22:30:00', confirmados: 0, datos: ['titulo' => 'Barra de la txosna']);
        Inscripcion::factory()->para($tarea, $this->administrador)->create();

        $this->obtener()->assertOk()->assertExactJson(['data' => [[
            'tarea' => [
                'id' => $tarea->id,
                'titulo' => 'Barra de la txosna',
                'tipo_tarea' => ['id' => $tarea->tipoTarea->id, 'nombre' => $tarea->tipoTarea->nombre],
                'estado' => 'publicada',
                'inicio' => '2027-08-05T22:30:00+02:00',
                'fin' => '2027-08-06T00:30:00+02:00',
                'plazas_minimas' => 2,
                'plazas_maximas' => 4,
                'plazas_ocupadas' => 1,
                'plazas_disponibles' => 3,
                'admite_lista_espera' => true,
                'antiguedad_minima' => null,
                'categorias_permitidas' => [],
                'mi_inscripcion' => null,
            ],
            'plazas_faltantes' => 1,
            'cubierta' => false,
        ]]]);
    }

    public function test_solo_salen_las_publicadas_que_no_estan_eliminadas(): void
    {
        $publicada = $this->publicada('2027-08-06 10:00:00');
        $this->publicada('2027-08-06 10:00:00', datos: ['estado' => 'borrador']);
        $this->publicada('2027-08-06 10:00:00', datos: ['estado' => 'cancelada']);
        $this->publicada('2027-08-06 10:00:00')->delete();

        $this->assertPanel([$publicada]);
    }

    /** Son las 12:00: la que termina a las 12:00 ya ha terminado. */
    public function test_salen_las_que_estan_en_curso_pero_no_las_terminadas(): void
    {
        $this->publicada('2027-08-05 10:00:00');
        $enCurso = $this->publicada('2027-08-05 10:00:01');
        $this->publicada('2027-08-01 10:00:00');

        $this->assertPanel([$enCurso]);
    }

    /** Además hay una inscripción en espera y otra cancelada, que no cuentan. */
    #[DataProvider('coberturas')]
    public function test_calcula_lo_que_falta_con_los_confirmados(int $minimas, int $confirmados, int $faltantes, bool $cubierta): void
    {
        $tarea = $this->publicada('2027-08-06 10:00:00', $confirmados, ['plazas_minimas' => $minimas]);
        Inscripcion::factory()->for($tarea)->enEspera()->create();
        Inscripcion::factory()->for($tarea)->cancelada()->create();

        $this->obtener()
            ->assertOk()
            ->assertJsonPath('data.0.plazas_faltantes', $faltantes)
            ->assertJsonPath('data.0.cubierta', $cubierta);
    }

    /** @return array<string, array{int, int, int, bool}> */
    public static function coberturas(): array
    {
        return [
            'sin nadie' => [2, 0, 2, false],
            'falta uno' => [2, 1, 1, false],
            'justo el mínimo' => [2, 2, 0, true],
            'más del mínimo' => [2, 3, 0, true],
            'mínimo de 0' => [0, 0, 0, true],
        ];
    }

    /** No por lo que falta, sino por el inicio. Las que empiezan a la vez, por id. */
    public function test_primero_las_no_cubiertas_y_cada_grupo_por_inicio(): void
    {
        $cubiertaTarde = $this->publicada('2027-08-08 10:00:00', confirmados: 2);
        $cubiertaPronto = $this->publicada('2027-08-05 13:00:00', confirmados: 2);
        $faltanDosTarde = $this->publicada('2027-08-09 10:00:00', confirmados: 0);
        $empateA = $this->publicada('2027-08-07 10:00:00', confirmados: 1);
        $empateB = $this->publicada('2027-08-07 10:00:00', confirmados: 0);
        $enCurso = $this->publicada('2027-08-05 11:00:00', confirmados: 1);

        $this->assertPanel([$enCurso, $empateA, $empateB, $faltanDosTarde, $cubiertaPronto, $cubiertaTarde]);
    }

    /** Una que cruza la medianoche solo sale el día en que empieza. */
    public function test_filtra_por_dia(): void
    {
        $nocturna = $this->publicada('2027-08-06 23:00:00');
        $siguiente = $this->publicada('2027-08-07 00:00:00');

        $this->assertPanel([$nocturna], ['dia' => '2027-08-06']);
        $this->assertPanel([$siguiente], ['dia' => '2027-08-07']);
    }

    public function test_filtra_por_tipo_de_tarea(): void
    {
        $tarea = $this->publicada('2027-08-06 10:00:00');
        $this->publicada('2027-08-06 10:00:00');

        $this->assertPanel([$tarea], ['tipo_tarea_id' => $tarea->tipo_tarea_id]);
        $this->assertPanel([], ['tipo_tarea_id' => 9999]);
    }

    public function test_los_filtros_se_combinan_y_uno_vacio_no_filtra(): void
    {
        $barra = TipoTarea::factory()->create();
        $buscada = $this->publicada('2027-08-06 10:00:00', datos: ['tipo_tarea_id' => $barra->id]);
        $otroDia = $this->publicada('2027-08-07 10:00:00', datos: ['tipo_tarea_id' => $barra->id]);
        $otroTipo = $this->publicada('2027-08-08 10:00:00');

        $this->assertPanel([$buscada], ['dia' => '2027-08-06', 'tipo_tarea_id' => $barra->id]);
        $this->assertPanel([$buscada, $otroDia, $otroTipo], ['dia' => '', 'tipo_tarea_id' => '']);
    }

    #[DataProvider('filtrosNoValidos')]
    public function test_un_filtro_no_valido_responde_422(string $filtro, string $valor): void
    {
        $this->obtener([$filtro => $valor])->assertUnprocessable()->assertOnlyJsonValidationErrors($filtro);
    }

    /** @return array<string, array{string, string}> */
    public static function filtrosNoValidos(): array
    {
        return [
            'día con otro formato' => ['dia', '05/08/2027'],
            'tipo no numérico' => ['tipo_tarea_id', 'barra'],
        ];
    }

    public function test_sin_tareas_la_lista_esta_vacia(): void
    {
        $this->obtener()->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_el_numero_de_consultas_no_depende_de_las_tareas(): void
    {
        $this->publicada('2027-08-06 10:00:00', confirmados: 1);
        $conUna = $this->consultasAlObtener();

        foreach (['07', '08', '09'] as $dia) {
            $tarea = $this->publicada("2027-08-{$dia} 10:00:00", confirmados: 2);
            $tarea->categoriasPermitidas()->attach($this->administrador->categoria_id);
        }

        $this->assertSame($conUna, $this->consultasAlObtener());
    }

    public function test_un_miembro_recibe_403(): void
    {
        $this->actingAs(Usuario::factory()->create())->getJson('/api/admin/cobertura')->assertForbidden();
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->getJson('/api/admin/cobertura')->assertUnauthorized();
    }

    /** @param  array<string, mixed>  $filtros */
    private function obtener(array $filtros = []): TestResponse
    {
        return $this->actingAs($this->administrador)->getJson('/api/admin/cobertura?'.Arr::query($filtros));
    }

    /**
     * @param  list<Tarea>  $esperadas  En el orden esperado.
     * @param  array<string, mixed>  $filtros
     */
    private function assertPanel(array $esperadas, array $filtros = []): void
    {
        $this->assertSame(array_column($esperadas, 'id'), $this->obtener($filtros)->assertOk()->json('data.*.tarea.id'));
    }

    /**
     * De dos horas, con un mínimo de 2 y un máximo de 4.
     *
     * @param  array<string, mixed>  $datos
     */
    private function publicada(string $inicio, int $confirmados = 0, array $datos = []): Tarea
    {
        $inicio = Carbon::parse($inicio);
        $tarea = Tarea::factory()->create([
            'estado' => 'publicada',
            'inicio' => $inicio,
            'fin' => $inicio->copy()->addHours(2),
            'limite_inscripcion' => $inicio->copy()->subDay(),
            'limite_cancelacion' => $inicio->copy()->subDay(),
            'plazas_minimas' => 2,
            'plazas_maximas' => 4,
            ...$datos,
        ]);
        Inscripcion::factory()->count($confirmados)->for($tarea)->create();

        return $tarea;
    }

    private function consultasAlObtener(): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->obtener()->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }
}
