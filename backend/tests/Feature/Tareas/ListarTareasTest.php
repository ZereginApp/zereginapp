<?php

namespace Tests\Feature\Tareas;

use App\Models\Categoria;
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
 * GET /api/tareas (listarTareas): esquema, visibilidad, orden, filtros, mi_inscripcion y acceso.
 */
class ListarTareasTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $miembro;

    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');

        $this->miembro = Usuario::factory()->create();
    }

    public function test_devuelve_el_esquema_tarea_resumen(): void
    {
        $tipo = TipoTarea::factory()->create(['nombre' => 'Barra']);
        $neska = Categoria::factory()->create(['nombre' => 'neska']);
        $blusa = Categoria::factory()->create(['nombre' => 'blusa']);
        $tarea = $this->tareaQueEmpiezaEl('2027-08-05 22:30:00', [
            'tipo_tarea_id' => $tipo->id,
            'titulo' => 'Barra de la txosna',
            'fin' => Carbon::parse('2027-08-06 01:30:00'),
            'plazas_minimas' => 2,
            'plazas_maximas' => 6,
            'antiguedad_minima' => 3,
            'admite_lista_espera' => true,
        ]);
        $tarea->categoriasPermitidas()->attach([$neska->id, $blusa->id]);

        $this->listar()->assertOk()->assertExactJson(['data' => [[
            'id' => $tarea->id,
            'titulo' => 'Barra de la txosna',
            'tipo_tarea' => ['id' => $tipo->id, 'nombre' => 'Barra'],
            'estado' => 'publicada',
            'inicio' => '2027-08-05T22:30:00+02:00',
            'fin' => '2027-08-06T01:30:00+02:00',
            'plazas_minimas' => 2,
            'plazas_maximas' => 6,
            'plazas_ocupadas' => 0,
            'plazas_disponibles' => 6,
            'admite_lista_espera' => true,
            'antiguedad_minima' => 3,
            'categorias_permitidas' => [
                ['id' => $blusa->id, 'nombre' => 'blusa'],
                ['id' => $neska->id, 'nombre' => 'neska'],
            ],
            'mi_inscripcion' => null,
        ]]]);
    }

    public function test_sin_tareas_la_lista_esta_vacia(): void
    {
        $this->listar()->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_no_incluye_borradores_ni_eliminadas(): void
    {
        $publicada = $this->publicada();
        $borrador = Tarea::factory()->create();
        $eliminada = $this->publicada(['estado' => 'cancelada']);
        /* Ni siquiera con inscripción. */
        $this->inscribir($borrador);
        $this->inscribir($eliminada, 'cancelada');
        $eliminada->delete();

        $this->assertListado([$publicada]);
    }

    public function test_un_administrador_tampoco_ve_los_borradores(): void
    {
        $publicada = $this->publicada();
        Tarea::factory()->create();

        $this->actingAs(Usuario::factory()->administrador()->create())
            ->getJson('/api/tareas')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$publicada->id]);
    }

    public function test_una_cancelada_solo_la_ve_quien_tiene_inscripcion(): void
    {
        $conInscripcion = $this->publicada(['estado' => 'cancelada']);
        $this->inscribir($conInscripcion, 'cancelada');
        $deOtroMiembro = $this->publicada(['estado' => 'cancelada']);
        Inscripcion::factory()->cancelada()->create(['tarea_id' => $deOtroMiembro->id]);
        $this->publicada(['estado' => 'cancelada']);

        $this->assertListado([$conInscripcion]);
    }

    public function test_incluye_las_que_ya_han_terminado(): void
    {
        $terminada = $this->tareaQueEmpiezaEl('2027-08-05 10:00:00');
        $this->travelTo(Carbon::parse('2027-08-07 12:00:00'));

        $this->assertListado([$terminada]);
    }

    public function test_ordena_por_inicio_y_desempata_por_id(): void
    {
        $ultima = $this->tareaQueEmpiezaEl('2027-08-06 10:00:00');
        $empateA = $this->tareaQueEmpiezaEl('2027-08-05 10:00:00');
        $empateB = $this->tareaQueEmpiezaEl('2027-08-05 10:00:00');
        $primera = $this->tareaQueEmpiezaEl('2027-08-04 10:00:00');

        $this->assertListado([$primera, $empateA, $empateB, $ultima]);
    }

    public function test_no_pagina(): void
    {
        /* Una más que las 20 por página de paginate(). */
        Tarea::factory()->count(21)->create(['estado' => 'publicada']);

        $this->listar()->assertOk()->assertJsonCount(21, 'data')->assertJsonMissingPath('meta');
    }

    public function test_filtra_por_el_dia_en_que_empieza_la_tarea(): void
    {
        $this->tareaQueEmpiezaEl('2027-08-04 22:30:00', ['fin' => Carbon::parse('2027-08-05 01:30:00')]);
        $delDia = $this->tareaQueEmpiezaEl('2027-08-05 23:59:59');
        $this->tareaQueEmpiezaEl('2027-08-06 00:00:00');

        $this->assertListado([$delDia], ['dia' => '2027-08-05']);
    }

    public function test_filtra_por_tipo_de_tarea(): void
    {
        $barra = $this->publicada();
        $this->publicada();

        $this->assertListado([$barra], ['tipo_tarea_id' => $barra->tipo_tarea_id]);
        $this->assertListado([], ['tipo_tarea_id' => 9999]);
    }

    #[DataProvider('valoresVerdaderos')]
    public function test_con_plazas_solo_devuelve_publicadas_con_plazas_libres(string $valor): void
    {
        $libre = $this->tareaQueEmpiezaEl('2027-08-05 10:00:00', ['plazas_maximas' => 2, 'plazas_minimas' => 1]);
        Inscripcion::factory()->create(['tarea_id' => $libre->id]);
        /* Ni la lista de espera ni las canceladas ocupan plaza. */
        Inscripcion::factory()->enEspera()->create(['tarea_id' => $libre->id]);
        Inscripcion::factory()->cancelada()->create(['tarea_id' => $libre->id]);
        $sinInscritos = $this->tareaQueEmpiezaEl('2027-08-05 11:00:00');
        $llena = $this->tareaQueEmpiezaEl('2027-08-05 12:00:00', ['plazas_maximas' => 2]);
        Inscripcion::factory()->count(2)->create(['tarea_id' => $llena->id]);
        /* Visible para el miembro y sin nadie confirmado, pero cancelada. */
        $this->inscribir($this->publicada(['estado' => 'cancelada']), 'cancelada');

        $this->assertListado([$libre, $sinInscritos], ['con_plazas' => $valor]);
    }

    /** @return array<string, array{string}> */
    public static function valoresVerdaderos(): array
    {
        return ['true' => ['true'], '1' => ['1']];
    }

    #[DataProvider('valoresQueNoFiltran')]
    public function test_con_plazas_false_o_vacio_no_filtra(string $valor): void
    {
        $llena = $this->tareaQueEmpiezaEl('2027-08-05 10:00:00', ['plazas_maximas' => 1, 'plazas_minimas' => 1]);
        Inscripcion::factory()->create(['tarea_id' => $llena->id]);
        $libre = $this->tareaQueEmpiezaEl('2027-08-05 11:00:00');

        $this->assertListado([$llena, $libre], ['con_plazas' => $valor]);
    }

    /** @return array<string, array{string}> */
    public static function valoresQueNoFiltran(): array
    {
        return ['false' => ['false'], '0' => ['0'], 'vacío' => ['']];
    }

    /** El plazo vencido es una regla de inscripción, no un filtro. */
    public function test_con_plazas_incluye_las_que_tienen_el_plazo_vencido(): void
    {
        $tarea = $this->tareaQueEmpiezaEl('2027-08-05 10:00:00');
        $this->travelTo(Carbon::parse('2027-08-05 09:00:00'));

        $this->assertListado([$tarea], ['con_plazas' => 'true']);
    }

    /** Cada una de las otras tareas incumple un solo filtro. */
    public function test_los_filtros_se_combinan(): void
    {
        $tipo = TipoTarea::factory()->create();
        $datos = ['tipo_tarea_id' => $tipo->id, 'plazas_maximas' => 2];
        $buscada = $this->tareaQueEmpiezaEl('2027-08-05 10:00:00', $datos);
        $this->tareaQueEmpiezaEl('2027-08-06 10:00:00', $datos);
        $this->tareaQueEmpiezaEl('2027-08-05 10:00:00', Arr::except($datos, 'tipo_tarea_id'));
        $llena = $this->tareaQueEmpiezaEl('2027-08-05 10:00:00', $datos);
        Inscripcion::factory()->count(2)->create(['tarea_id' => $llena->id]);
        $this->tareaQueEmpiezaEl('2027-08-05 10:00:00', [...$datos, 'estado' => 'borrador']);

        $this->assertListado([$buscada], ['dia' => '2027-08-05', 'tipo_tarea_id' => $tipo->id, 'con_plazas' => 'true']);
    }

    #[DataProvider('filtrosNoValidos')]
    public function test_un_filtro_no_valido_responde_422(string $filtro, mixed $valor, string $mensaje): void
    {
        $this->listar([$filtro => $valor])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors([$filtro => $mensaje]);
    }

    /** @return array<string, array{string, mixed, string}> */
    public static function filtrosNoValidos(): array
    {
        $mensajePlazas = 'El campo con plazas no está en la lista de valores permitidos.';

        return [
            'día en otro formato' => ['dia', '05/08/2027', 'El campo día debe ser una fecha sin hora, como 2027-08-05.'],
            'tipo que no es un número' => ['tipo_tarea_id', 'barra', 'El campo tipo de tarea debe ser un número entero.'],
            'con_plazas desconocido' => ['con_plazas', 'si', $mensajePlazas],
            'con_plazas como lista' => ['con_plazas', ['true'], $mensajePlazas],
        ];
    }

    public function test_cada_tarea_incluye_su_ocupacion(): void
    {
        $tarea = $this->publicada(['plazas_maximas' => 3]);
        Inscripcion::factory()->count(2)->create(['tarea_id' => $tarea->id]);
        Inscripcion::factory()->enEspera()->create(['tarea_id' => $tarea->id]);
        Inscripcion::factory()->cancelada()->create(['tarea_id' => $tarea->id]);

        $this->listar()
            ->assertOk()
            ->assertJsonPath('data.0.plazas_ocupadas', 2)
            ->assertJsonPath('data.0.plazas_disponibles', 1);
    }

    public function test_las_plazas_disponibles_nunca_son_negativas(): void
    {
        $tarea = $this->publicada(['plazas_maximas' => 2]);
        Inscripcion::factory()->count(3)->create(['tarea_id' => $tarea->id]);

        $this->listar()->assertOk()->assertJsonPath('data.0.plazas_disponibles', 0);
    }

    public function test_mi_inscripcion_es_null_si_solo_hay_inscritos_otros_miembros(): void
    {
        Inscripcion::factory()->create(['tarea_id' => $this->publicada()->id]);

        $tareas = $this->listar()->assertOk()->json('data');

        $this->assertArrayHasKey('mi_inscripcion', $tareas[0]);
        $this->assertNull($tareas[0]['mi_inscripcion']);
    }

    #[DataProvider('estadosSinPosicion')]
    public function test_mi_inscripcion_fuera_de_la_lista_de_espera_no_tiene_posicion(string $estadoTarea, string $estado): void
    {
        $tarea = $this->publicada(['estado' => $estadoTarea]);
        Inscripcion::factory()->create(['tarea_id' => $tarea->id]);
        $this->inscribir($tarea, $estado);

        $this->assertMiInscripcion(['estado' => $estado, 'posicion_espera' => null]);
    }

    /** @return array<string, array{string, string}> */
    public static function estadosSinPosicion(): array
    {
        return [
            'confirmada' => ['publicada', 'confirmada'],
            'cancelada en una tarea publicada' => ['publicada', 'cancelada'],
            'cancelada en una tarea cancelada' => ['cancelada', 'cancelada'],
        ];
    }

    public function test_la_posicion_de_espera_sigue_el_orden_de_llegada(): void
    {
        $tarea = $this->publicada();
        $this->inscribir($tarea, 'en_espera', '2027-07-01 10:00:00');
        /* Con un id mayor que el del miembro, pero llegó antes. */
        $this->enEsperaDesde($tarea, '2027-07-01 09:00:00');
        $this->enEsperaDesde($tarea, '2027-07-01 11:00:00');
        /* No cuentan: otra tarea, una confirmada y una cancelada. */
        $this->enEsperaDesde($this->publicada(['estado' => 'borrador']), '2027-07-01 08:00:00');
        Inscripcion::factory()->create(['tarea_id' => $tarea->id]);
        Inscripcion::factory()->cancelada()->create(['tarea_id' => $tarea->id]);

        $this->assertMiInscripcion(['estado' => 'en_espera', 'posicion_espera' => 2]);
    }

    public function test_un_empate_en_la_lista_de_espera_se_resuelve_por_id(): void
    {
        $tarea = $this->publicada();
        /* Dos antes y una después: contando al revés daría 2. */
        $this->enEsperaDesde($tarea, '2027-07-01 10:00:00');
        $this->enEsperaDesde($tarea, '2027-07-01 10:00:00');
        $this->inscribir($tarea, 'en_espera', '2027-07-01 10:00:00');
        $this->enEsperaDesde($tarea, '2027-07-01 10:00:00');

        $this->assertMiInscripcion(['estado' => 'en_espera', 'posicion_espera' => 3]);
    }

    /** Con categorías, inscritos y el miembro en espera en todas, para que se ejecuten las mismas consultas. */
    public function test_el_numero_de_consultas_no_depende_de_las_tareas(): void
    {
        $this->tareaCompleta();
        $conUna = $this->consultasAlListar();

        $this->tareaCompleta();
        $this->tareaCompleta();
        $conTres = $this->consultasAlListar();

        $this->assertSame($conUna, $conTres);
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->getJson('/api/tareas')->assertUnauthorized();
    }

    /** @param  array<string, mixed>  $filtros */
    private function listar(array $filtros = []): TestResponse
    {
        return $this->actingAs($this->miembro)->getJson('/api/tareas?'.Arr::query($filtros));
    }

    /**
     * Comprueba qué tareas salen y en qué orden.
     *
     * @param  list<Tarea>  $esperadas
     * @param  array<string, mixed>  $filtros
     */
    private function assertListado(array $esperadas, array $filtros = []): void
    {
        $ids = $this->listar($filtros)->assertOk()->json('data.*.id');

        $this->assertSame(array_map(fn (Tarea $tarea) => $tarea->id, $esperadas), $ids);
    }

    /**
     * Con una sola tarea en el catálogo.
     *
     * @param  array{estado: string, posicion_espera: int|null}  $esperada
     */
    private function assertMiInscripcion(array $esperada): void
    {
        $this->listar()->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.mi_inscripcion', $esperada);
    }

    /** @param  array<string, mixed>  $datos */
    private function publicada(array $datos = []): Tarea
    {
        return Tarea::factory()->create(['estado' => 'publicada', ...$datos]);
    }

    /**
     * Una tarea publicada de dos horas, con fechas coherentes entre sí. $inicio, en hora de Madrid.
     *
     * @param  array<string, mixed>  $datos
     */
    private function tareaQueEmpiezaEl(string $inicio, array $datos = []): Tarea
    {
        $inicio = Carbon::parse($inicio);

        return $this->publicada([
            'inicio' => $inicio,
            'fin' => $inicio->copy()->addHours(2),
            'limite_inscripcion' => $inicio->copy()->subDay(),
            'limite_cancelacion' => $inicio->copy()->subHours(2),
            ...$datos,
        ]);
    }

    /** Inscribe al miembro de la sesión. */
    private function inscribir(Tarea $tarea, string $estado = 'confirmada', ?string $enEsperaDesde = null): void
    {
        $inscripcion = Inscripcion::factory()->para($tarea, $this->miembro);

        match ($estado) {
            'confirmada' => $inscripcion->create(),
            'en_espera' => $inscripcion->enEspera()->create(['en_espera_desde' => $enEsperaDesde ?? now()]),
            'cancelada' => $inscripcion->cancelada()->create(),
        };
    }

    /** Pone en espera a otro miembro. */
    private function enEsperaDesde(Tarea $tarea, string $fecha): void
    {
        Inscripcion::factory()->enEspera()->create(['tarea_id' => $tarea->id, 'en_espera_desde' => $fecha]);
    }

    private function tareaCompleta(): void
    {
        $tarea = $this->publicada();
        $tarea->categoriasPermitidas()->attach(Categoria::factory()->count(2)->create());
        Inscripcion::factory()->count(2)->create(['tarea_id' => $tarea->id]);
        $this->inscribir($tarea, 'en_espera');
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
