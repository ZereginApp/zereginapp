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
 * GET /api/admin/tareas (listarTareasAdmin): esquema, orden, filtros, ocupación y acceso.
 */
class ListarTareasAdminTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $administrador;

    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');

        $this->administrador = Usuario::factory()->administrador()->create();
    }

    public function test_devuelve_el_esquema_tarea_resumen_con_mi_inscripcion_null(): void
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
            'estado' => 'borrador',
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

    public function test_mi_inscripcion_es_null_aunque_el_administrador_este_inscrito(): void
    {
        $tarea = Tarea::factory()->create(['estado' => 'publicada']);
        Inscripcion::factory()->para($tarea, $this->administrador)->create();

        $tareas = $this->listar()->assertOk()->json('data');

        $this->assertSame(1, $tareas[0]['plazas_ocupadas']);
        $this->assertArrayHasKey('mi_inscripcion', $tareas[0]);
        $this->assertNull($tareas[0]['mi_inscripcion']);
    }

    public function test_sin_tareas_la_lista_esta_vacia(): void
    {
        $this->listar()->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_incluye_todos_los_estados_y_excluye_las_eliminadas(): void
    {
        $borrador = $this->tareaQueEmpiezaEl('2027-08-05 10:00:00');
        $publicada = $this->tareaQueEmpiezaEl('2027-08-05 11:00:00', ['estado' => 'publicada']);
        $cancelada = $this->tareaQueEmpiezaEl('2027-08-05 12:00:00', ['estado' => 'cancelada']);
        $this->tareaQueEmpiezaEl('2027-08-05 13:00:00')->delete();

        $this->assertListado([$borrador, $publicada, $cancelada]);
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
        Tarea::factory()->count(21)->create();

        $this->listar()->assertOk()->assertJsonCount(21, 'data')->assertJsonMissingPath('meta');
    }

    #[DataProvider('estados')]
    public function test_filtra_por_estado(string $estado): void
    {
        $tareas = [];
        foreach (['borrador', 'publicada', 'cancelada'] as $cada) {
            $tareas[$cada] = Tarea::factory()->create(['estado' => $cada]);
        }

        $this->assertListado([$tareas[$estado]], ['estado' => $estado]);
    }

    /** @return array<string, array{string}> */
    public static function estados(): array
    {
        return [
            'borrador' => ['borrador'],
            'publicada' => ['publicada'],
            'cancelada' => ['cancelada'],
        ];
    }

    public function test_filtra_por_el_dia_en_que_empieza_la_tarea(): void
    {
        $this->tareaQueEmpiezaEl('2027-08-04 23:59:59');
        $alEmpezarElDia = $this->tareaQueEmpiezaEl('2027-08-05 00:00:00');
        $alTerminarElDia = $this->tareaQueEmpiezaEl('2027-08-05 23:59:59');
        $this->tareaQueEmpiezaEl('2027-08-06 00:00:00');

        $this->assertListado([$alEmpezarElDia, $alTerminarElDia], ['dia' => '2027-08-05']);
    }

    public function test_una_tarea_que_cruza_la_medianoche_solo_aparece_el_dia_en_que_empieza(): void
    {
        $nocturna = $this->tareaQueEmpiezaEl('2027-08-05 22:30:00', ['fin' => Carbon::parse('2027-08-06 01:30:00')]);

        $this->assertListado([$nocturna], ['dia' => '2027-08-05']);
        $this->assertListado([], ['dia' => '2027-08-06']);
    }

    /** El 31 de octubre de 2027 dura 25 horas: sumar 24 dejaría fuera la última. */
    public function test_el_dia_del_cambio_de_hora_se_incluye_entero(): void
    {
        $ultimaHora = $this->tareaQueEmpiezaEl('2027-10-31 23:30:00');
        $this->tareaQueEmpiezaEl('2027-11-01 00:00:00');

        $this->assertListado([$ultimaHora], ['dia' => '2027-10-31']);
    }

    public function test_filtra_por_tipo_de_tarea(): void
    {
        $barra = Tarea::factory()->create();
        Tarea::factory()->create();

        $this->assertListado([$barra], ['tipo_tarea_id' => $barra->tipo_tarea_id]);
    }

    public function test_un_tipo_de_tarea_que_no_existe_da_una_lista_vacia(): void
    {
        Tarea::factory()->create();

        $this->assertListado([], ['tipo_tarea_id' => 9999]);
    }

    /** Cada una de las otras tareas incumple un solo filtro. */
    public function test_los_filtros_se_combinan(): void
    {
        $tipo = TipoTarea::factory()->create();
        $datos = ['estado' => 'publicada', 'tipo_tarea_id' => $tipo->id];
        $buscada = $this->tareaQueEmpiezaEl('2027-08-05 10:00:00', $datos);
        $this->tareaQueEmpiezaEl('2027-08-05 10:00:00', [...$datos, 'estado' => 'borrador']);
        $this->tareaQueEmpiezaEl('2027-08-06 10:00:00', $datos);
        $this->tareaQueEmpiezaEl('2027-08-05 10:00:00', Arr::except($datos, 'tipo_tarea_id'));

        $this->assertListado([$buscada], [...$datos, 'dia' => '2027-08-05']);
    }

    public function test_un_filtro_vacio_no_filtra(): void
    {
        $tarea = Tarea::factory()->create();

        $this->assertListado([$tarea], ['estado' => '', 'dia' => '', 'tipo_tarea_id' => '']);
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
        $mensajeDia = 'El campo día debe ser una fecha sin hora, como 2027-08-05.';

        return [
            'estado desconocido' => ['estado', 'terminada', 'El campo estado no está en la lista de valores permitidos.'],
            'día con hora' => ['dia', '2027-08-05T10:00:00+02:00', $mensajeDia],
            'día en otro formato' => ['dia', '05/08/2027', $mensajeDia],
            'día que no existe' => ['dia', '2027-02-30', $mensajeDia],
            'día como lista' => ['dia', ['2027-08-05'], $mensajeDia],
            'tipo que no es un número' => ['tipo_tarea_id', 'barra', 'El campo tipo de tarea debe ser un número entero.'],
        ];
    }

    public function test_cada_tarea_incluye_su_ocupacion(): void
    {
        $llena = $this->tareaQueEmpiezaEl('2027-08-05 10:00:00', ['plazas_maximas' => 3]);
        Inscripcion::factory()->count(3)->create(['tarea_id' => $llena->id]);
        Inscripcion::factory()->enEspera()->create(['tarea_id' => $llena->id]);
        $conPlazas = $this->tareaQueEmpiezaEl('2027-08-05 11:00:00', ['plazas_maximas' => 3]);
        Inscripcion::factory()->create(['tarea_id' => $conPlazas->id]);
        Inscripcion::factory()->cancelada()->create(['tarea_id' => $conPlazas->id]);

        $this->listar()
            ->assertOk()
            ->assertJsonPath('data.0.plazas_ocupadas', 3)
            ->assertJsonPath('data.0.plazas_disponibles', 0)
            ->assertJsonPath('data.1.plazas_ocupadas', 1)
            ->assertJsonPath('data.1.plazas_disponibles', 2);
    }

    /** Con categorías e inscripciones en todas, para que se ejecuten las mismas consultas. */
    public function test_el_numero_de_consultas_no_depende_de_las_tareas(): void
    {
        $this->tareaCompleta();
        $conUna = $this->consultasAlListar();

        $this->tareaCompleta();
        $this->tareaCompleta();
        $conTres = $this->consultasAlListar();

        $this->assertSame($conUna, $conTres);
    }

    public function test_un_miembro_recibe_403(): void
    {
        $this->actingAs(Usuario::factory()->create())->getJson('/api/admin/tareas')->assertForbidden();
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->getJson('/api/admin/tareas')->assertUnauthorized();
    }

    /** @param  array<string, mixed>  $filtros */
    private function listar(array $filtros = []): TestResponse
    {
        return $this->actingAs($this->administrador)->getJson('/api/admin/tareas?'.Arr::query($filtros));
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
     * Una tarea de dos horas, con fechas coherentes entre sí. $inicio, en hora de Madrid.
     *
     * @param  array<string, mixed>  $datos
     */
    private function tareaQueEmpiezaEl(string $inicio, array $datos = []): Tarea
    {
        $inicio = Carbon::parse($inicio);

        return Tarea::factory()->create([
            'inicio' => $inicio,
            'fin' => $inicio->copy()->addHours(2),
            'limite_inscripcion' => $inicio->copy()->subDay(),
            'limite_cancelacion' => $inicio->copy()->subHours(2),
            ...$datos,
        ]);
    }

    private function tareaCompleta(): void
    {
        $tarea = Tarea::factory()->create();
        $tarea->categoriasPermitidas()->attach(Categoria::factory()->count(2)->create());
        Inscripcion::factory()->count(2)->create(['tarea_id' => $tarea->id]);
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
