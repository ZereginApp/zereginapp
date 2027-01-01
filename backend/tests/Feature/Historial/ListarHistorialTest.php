<?php

namespace Tests\Feature\Historial;

use App\Enums\TipoAccion;
use App\Models\HistorialAccion;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Services\Historial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * GET /api/admin/historial (listarHistorial): esquema, orden, paginación, filtros, tareas eliminadas,
 * miembros anonimizados, solo lectura y acceso.
 */
class ListarHistorialTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $administrador;

    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');

        $this->travelTo(Carbon::parse('2027-07-01 12:00:00'));
        $this->administrador = Usuario::factory()->administrador()->create(['nombre' => 'Jon', 'apellidos' => 'Vega']);
    }

    public function test_devuelve_el_esquema_historial_accion(): void
    {
        $ane = Usuario::factory()->create(['nombre' => 'Ane', 'apellidos' => 'Ruiz']);
        $origen = Tarea::factory()->create(['titulo' => 'Barra', 'inicio' => '2027-08-05 10:00:00']);
        $destino = Tarea::factory()->create(['titulo' => 'Cocina', 'inicio' => '2027-08-06 10:00:00']);
        $mover = $this->registrar(TipoAccion::Mover, [$ane], $origen, $destino);

        $this->listar()->assertOk()->assertJsonPath('data', [[
            'id' => $mover->id,
            'tipo_accion' => 'mover',
            'administrador' => ['id' => $this->administrador->id, 'nombre' => 'Jon', 'apellidos' => 'Vega'],
            'usuarios_afectados' => [['id' => $ane->id, 'nombre' => 'Ane', 'apellidos' => 'Ruiz']],
            'tarea' => ['id' => $origen->id, 'titulo' => 'Barra', 'inicio' => '2027-08-05T10:00:00+02:00', 'eliminada' => false],
            'tarea_destino' => ['id' => $destino->id, 'titulo' => 'Cocina', 'inicio' => '2027-08-06T10:00:00+02:00', 'eliminada' => false],
            'motivo' => 'Un motivo.',
            'created_at' => '2027-07-01T12:00:00+02:00',
        ]]);
    }

    public function test_sin_tareas_las_dos_son_null(): void
    {
        $this->registrar(TipoAccion::BajaMiembro, [Usuario::factory()->create()]);

        $this->listar()->assertOk()->assertJsonPath('data.0.tarea', null)->assertJsonPath('data.0.tarea_destino', null);
    }

    /** Las del mismo segundo, por id descendente. */
    public function test_ordena_de_la_mas_reciente_a_la_mas_antigua(): void
    {
        $reciente = $this->registrarEl('2027-06-03 10:00:00');
        $antigua = $this->registrarEl('2027-06-01 10:00:00');
        $empateA = $this->registrarEl('2027-06-02 10:00:00');
        $empateB = $this->registrarEl('2027-06-02 10:00:00');

        $this->assertEntradas([$reciente, $empateB, $empateA, $antigua]);
    }

    public function test_pagina_de_20_en_20_y_los_enlaces_conservan_los_filtros(): void
    {
        $ane = Usuario::factory()->create();
        $tarea = Tarea::factory()->create();
        for ($i = 0; $i < 21; $i++) {
            $this->registrar(TipoAccion::Anadir, [$ane], $tarea);
        }
        $this->registrar(TipoAccion::BajaMiembro, [Usuario::factory()->create()]);

        $primera = $this->listar(['tarea_id' => $tarea->id, 'usuario_id' => $ane->id])
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.total', 21);

        $this->getJson($primera->json('links.next'))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 21);
    }

    public function test_filtra_por_la_tarea_de_origen_o_de_destino(): void
    {
        $ane = Usuario::factory()->create();
        [$barra, $cocina, $otra] = Tarea::factory()->count(3)->create();
        $anadir = $this->registrar(TipoAccion::Anadir, [$ane], $barra);
        $sale = $this->registrar(TipoAccion::Mover, [$ane], $barra, $cocina);
        $llega = $this->registrar(TipoAccion::Mover, [$ane], $otra, $barra);
        $this->registrar(TipoAccion::Mover, [$ane], $otra, $cocina);
        $this->registrar(TipoAccion::BajaMiembro, [$ane]);

        $this->assertEntradas([$llega, $sale, $anadir], ['tarea_id' => $barra->id]);
    }

    /** No salen las que hizo él como administrador. */
    public function test_filtra_por_el_miembro_afectado(): void
    {
        $ane = Usuario::factory()->create();
        $sobreEl = $this->registrar(TipoAccion::BajaMiembro, [$ane, $this->administrador]);
        $this->registrar(TipoAccion::BajaMiembro, [$ane]);

        $this->assertEntradas([$sobreEl], ['usuario_id' => $this->administrador->id]);
    }

    public function test_los_filtros_se_combinan(): void
    {
        [$ane, $mikel] = Usuario::factory()->count(2)->create();
        [$barra, $cocina] = Tarea::factory()->count(2)->create();
        $buscada = $this->registrar(TipoAccion::Mover, [$ane], $cocina, $barra);
        $this->registrar(TipoAccion::Mover, [$mikel], $cocina, $barra);
        $this->registrar(TipoAccion::Anadir, [$ane], $cocina);

        $this->assertEntradas([$buscada], ['tarea_id' => $barra->id, 'usuario_id' => $ane->id]);
    }

    public function test_un_filtro_vacio_no_filtra_y_un_id_que_no_existe_da_una_lista_vacia(): void
    {
        $entrada = $this->registrarEl('2027-06-01 10:00:00');

        $this->assertEntradas([$entrada], ['tarea_id' => '', 'usuario_id' => '']);
        $this->assertEntradas([], ['tarea_id' => 9999]);
        $this->assertEntradas([], ['usuario_id' => 9999]);
    }

    #[DataProvider('filtros')]
    public function test_un_filtro_no_numerico_responde_422(string $filtro): void
    {
        $this->listar([$filtro => 'barra'])->assertUnprocessable()->assertOnlyJsonValidationErrors($filtro);
    }

    /** @return array<string, array{string}> */
    public static function filtros(): array
    {
        return ['tarea' => ['tarea_id'], 'miembro' => ['usuario_id']];
    }

    public function test_las_tareas_eliminadas_se_siguen_mostrando(): void
    {
        [$origen, $destino] = Tarea::factory()->count(2)->create();
        $entrada = $this->registrar(TipoAccion::Mover, [Usuario::factory()->create()], $origen, $destino);
        $origen->delete();
        $destino->delete();

        $this->assertEntradas([$entrada], ['tarea_id' => $origen->id]);
        $this->listar()
            ->assertOk()
            ->assertJsonPath('data.0.tarea.titulo', $origen->titulo)
            ->assertJsonPath('data.0.tarea.eliminada', true)
            ->assertJsonPath('data.0.tarea_destino.eliminada', true);
    }

    public function test_un_miembro_anonimizado_sale_anonimizado_sin_modificar_el_historial(): void
    {
        $ane = Usuario::factory()->create(['nombre' => 'Ane', 'apellidos' => 'Ruiz']);
        $this->registrar(TipoAccion::BajaMiembro, [$ane]);
        $antes = DB::table('historial_acciones')->get()->toArray();

        $ane->update(['nombre' => 'Miembro', 'apellidos' => 'anonimizado']);

        $this->listar()->assertOk()->assertJsonPath('data.0.usuarios_afectados', [
            ['id' => $ane->id, 'nombre' => 'Miembro', 'apellidos' => 'anonimizado'],
        ]);
        $this->assertEquals($antes, DB::table('historial_acciones')->get()->toArray());
    }

    /** Los dos anonimizados se llaman igual: van por id, aunque se registraran al revés. */
    public function test_ordena_los_afectados_por_apellidos_nombre_e_id(): void
    {
        [$anonimoA, $anonimoB] = Usuario::factory()->count(2)->create(['nombre' => 'Miembro', 'apellidos' => 'anonimizado']);
        $unai = Usuario::factory()->create(['nombre' => 'Unai', 'apellidos' => 'abad']);
        $ane = Usuario::factory()->create(['nombre' => 'Ane', 'apellidos' => 'abad']);
        $this->registrar(TipoAccion::CancelarTarea, [$anonimoB, $unai, $anonimoA, $ane], Tarea::factory()->create());

        $this->listar()->assertOk()->assertJsonPath(
            'data.0.usuarios_afectados.*.id',
            [$ane->id, $unai->id, $anonimoA->id, $anonimoB->id],
        );
    }

    public function test_cancelar_una_tarea_sin_inscritos_no_tiene_afectados(): void
    {
        $this->registrar(TipoAccion::CancelarTarea, [], Tarea::factory()->create());

        $this->listar()->assertOk()->assertJsonPath('data.0.usuarios_afectados', []);
    }

    /** Recorre las rutas registradas: una nueva para modificar o borrar hace fallar la prueba. */
    public function test_el_historial_es_de_solo_lectura(): void
    {
        $metodos = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($ruta) => str_contains($ruta->uri(), 'historial'))
            ->flatMap(fn ($ruta) => $ruta->methods())
            ->unique()
            ->values()
            ->all();

        $this->assertSame(['GET', 'HEAD'], $metodos);
    }

    public function test_el_numero_de_consultas_no_depende_de_las_entradas_ni_de_los_afectados(): void
    {
        $this->registrarMovimiento(afectados: 1);
        $conUna = $this->consultasAlListar();

        for ($i = 0; $i < 4; $i++) {
            $this->registrarMovimiento(afectados: 3);
        }

        $this->assertSame($conUna, $this->consultasAlListar());
    }

    public function test_un_miembro_recibe_403(): void
    {
        $this->actingAs(Usuario::factory()->create())->getJson('/api/admin/historial')->assertForbidden();
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->getJson('/api/admin/historial')->assertUnauthorized();
    }

    /** @param  array<string, mixed>  $filtros */
    private function listar(array $filtros = []): TestResponse
    {
        return $this->actingAs($this->administrador)->getJson('/api/admin/historial?'.Arr::query($filtros));
    }

    /**
     * @param  list<HistorialAccion>  $esperadas  En el orden esperado.
     * @param  array<string, mixed>  $filtros
     */
    private function assertEntradas(array $esperadas, array $filtros = []): void
    {
        $this->assertSame(array_column($esperadas, 'id'), $this->listar($filtros)->assertOk()->json('data.*.id'));
    }

    /** @param  list<Usuario>  $afectados */
    private function registrar(TipoAccion $tipo, array $afectados, ?Tarea $tarea = null, ?Tarea $destino = null): HistorialAccion
    {
        return app(Historial::class)->registrar($this->administrador, $tipo, 'Un motivo.', $afectados, $tarea, $destino);
    }

    private function registrarEl(string $fecha): HistorialAccion
    {
        return HistorialAccion::factory()->create(['created_at' => $fecha]);
    }

    /** Con un administrador y unas tareas distintos en cada entrada. */
    private function registrarMovimiento(int $afectados): void
    {
        app(Historial::class)->registrar(
            Usuario::factory()->administrador()->create(),
            TipoAccion::Mover,
            'Un motivo.',
            Usuario::factory()->count($afectados)->create(),
            ...Tarea::factory()->count(2)->create()->all(),
        );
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
