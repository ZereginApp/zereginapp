<?php

namespace Tests\Feature\Tareas;

use App\Models\Categoria;
use App\Models\Inscripcion;
use App\Models\Tarea;
use App\Models\TipoTarea;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * GET /api/admin/tareas/{tarea} (obtenerTareaAdmin): esquema, estados, ocupación, 404 y acceso.
 */
class VerTareaAdminTest extends TestCase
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

    public function test_devuelve_la_tarea_con_el_esquema_tarea_detalle(): void
    {
        $this->travelTo(Carbon::parse('2027-07-01 12:00:00'));
        $this->administrador->update(['anio_ingreso' => 2020]);
        $tipo = TipoTarea::factory()->create(['nombre' => 'Barra']);
        $neska = Categoria::factory()->create(['nombre' => 'neska']);
        $blusa = Categoria::factory()->create(['nombre' => 'blusa']);
        $tarea = Tarea::factory()->con($tipo, $this->administrador)->create([
            'titulo' => 'Barra de la txosna',
            'descripcion' => 'Servir en la barra.',
            'inicio' => Carbon::parse('2027-08-05 22:30:00'),
            'fin' => Carbon::parse('2027-08-06 01:30:00'),
            'punto_encuentro' => 'Plaza de la Virgen Blanca',
            'instrucciones' => 'Traed el pañuelo.',
            'plazas_minimas' => 2,
            'plazas_maximas' => 6,
            'antiguedad_minima' => 3,
            'limite_inscripcion' => Carbon::parse('2027-08-04 20:00:00'),
            'limite_cancelacion' => Carbon::parse('2027-08-05 12:00:00'),
            'admite_lista_espera' => true,
            /* El responsable es una mejora: aunque la columna tenga valor, sale null. */
            'responsable_id' => $this->administrador->id,
        ]);
        $tarea->categoriasPermitidas()->attach([$neska->id, $blusa->id]);

        $this->ver($tarea)->assertOk()->assertExactJson(['data' => [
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
            'descripcion' => 'Servir en la barra.',
            'punto_encuentro' => 'Plaza de la Virgen Blanca',
            'instrucciones' => 'Traed el pañuelo.',
            'limite_inscripcion' => '2027-08-04T20:00:00+02:00',
            'limite_cancelacion' => '2027-08-05T12:00:00+02:00',
            'en_espera' => 0,
            'mi_inscripcion' => null,
            'puede_inscribirse' => false,
            'motivos' => ['tarea_no_publicada', 'categoria_no_permitida'],
            'responsable' => null,
        ]]);
    }

    #[DataProvider('estados')]
    public function test_devuelve_la_tarea_en_cualquier_estado(string $estado): void
    {
        $tarea = Tarea::factory()->create(['estado' => $estado]);

        $this->ver($tarea)->assertOk()->assertJsonPath('data.estado', $estado);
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

    /** Son los del administrador que hace la petición, no los de otro inscrito. */
    public function test_calcula_mi_inscripcion_y_los_motivos_para_el_administrador(): void
    {
        $tarea = Tarea::factory()->create(['estado' => 'publicada']);
        Inscripcion::factory()->for($tarea)->create();

        $this->ver($tarea)
            ->assertOk()
            ->assertJsonPath('data.mi_inscripcion', null)
            ->assertJsonPath('data.puede_inscribirse', true)
            ->assertJsonPath('data.motivos', []);

        Inscripcion::factory()->para($tarea, $this->administrador)->enEspera()->create();

        $this->ver($tarea)
            ->assertOk()
            ->assertJsonPath('data.mi_inscripcion', ['estado' => 'en_espera', 'posicion_espera' => 1])
            ->assertJsonPath('data.puede_inscribirse', false)
            ->assertJsonPath('data.motivos', ['ya_inscrito']);
    }

    public function test_sin_categorias_la_lista_esta_vacia(): void
    {
        $this->ver(Tarea::factory()->create())->assertOk()->assertJsonPath('data.categorias_permitidas', []);
    }

    public function test_calcula_la_ocupacion_con_las_confirmadas_y_las_en_espera(): void
    {
        $tarea = Tarea::factory()->create(['plazas_maximas' => 4]);
        Inscripcion::factory()->count(3)->create(['tarea_id' => $tarea->id]);
        Inscripcion::factory()->count(2)->enEspera()->create(['tarea_id' => $tarea->id]);
        Inscripcion::factory()->cancelada()->create(['tarea_id' => $tarea->id]);
        /* Las inscripciones de otra tarea no cuentan. */
        Inscripcion::factory()->create();

        $this->ver($tarea)->assertOk()->assertJson(['data' => [
            'plazas_ocupadas' => 3,
            'plazas_disponibles' => 1,
            'en_espera' => 2,
        ]]);
    }

    public function test_las_plazas_disponibles_nunca_son_negativas(): void
    {
        $tarea = Tarea::factory()->create(['plazas_minimas' => 0, 'plazas_maximas' => 2]);
        Inscripcion::factory()->count(3)->create(['tarea_id' => $tarea->id]);

        $this->ver($tarea)->assertOk()->assertJsonPath('data.plazas_disponibles', 0);
    }

    /**
     * La ocupación se cuenta en la base de datos: no hay una consulta por inscripción ni por
     * categoría, y no se leen las filas de las inscripciones, solo su recuento.
     */
    public function test_el_numero_de_consultas_no_depende_de_las_inscripciones(): void
    {
        $vacia = Tarea::factory()->create();
        $llena = Tarea::factory()->create(['plazas_maximas' => 20]);
        Inscripcion::factory()->count(10)->create(['tarea_id' => $llena->id]);
        Inscripcion::factory()->count(5)->enEspera()->create(['tarea_id' => $llena->id]);
        $llena->categoriasPermitidas()->attach(Categoria::factory()->count(3)->create());

        $consultasVacia = $this->consultasAlVer($vacia);
        $consultasLlena = $this->consultasAlVer($llena);

        $this->assertCount(count($consultasVacia), $consultasLlena);
        foreach ($consultasLlena as $consulta) {
            /* SQLite pone los nombres entre comillas dobles y MySQL, entre comillas invertidas. Con ^,
            porque exists(select * …) no lee las filas. */
            $this->assertDoesNotMatchRegularExpression('/^select \* from [`"]inscripciones[`"]/', $consulta);
        }
    }

    public function test_una_tarea_eliminada_responde_404(): void
    {
        $tarea = Tarea::factory()->create();
        $tarea->delete();

        $this->ver($tarea)
            ->assertNotFound()
            ->assertExactJson(['message' => 'No se ha encontrado el recurso.']);
    }

    public function test_un_id_que_no_existe_responde_404(): void
    {
        $this->actingAs($this->administrador)
            ->getJson('/api/admin/tareas/9999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'No se ha encontrado el recurso.']);
    }

    public function test_un_miembro_recibe_403(): void
    {
        $tarea = Tarea::factory()->create(['estado' => 'publicada']);

        $this->actingAs(Usuario::factory()->create())
            ->getJson("/api/admin/tareas/{$tarea->id}")
            ->assertForbidden();
    }

    /** El rol se comprueba antes de buscar la tarea: no revela qué ids existen. */
    public function test_un_miembro_recibe_403_tambien_con_un_id_que_no_existe(): void
    {
        $this->actingAs(Usuario::factory()->create())
            ->getJson('/api/admin/tareas/9999')
            ->assertForbidden();
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->getJson('/api/admin/tareas/'.Tarea::factory()->create()->id)->assertUnauthorized();
    }

    public function test_el_scope_con_ocupacion_cuenta_lo_mismo_que_cargar_ocupacion(): void
    {
        $tarea = Tarea::factory()->create();
        Inscripcion::factory()->count(2)->create(['tarea_id' => $tarea->id]);
        Inscripcion::factory()->enEspera()->create(['tarea_id' => $tarea->id]);
        Inscripcion::factory()->cancelada()->create(['tarea_id' => $tarea->id]);

        $conScope = Tarea::query()->conOcupacion()->findOrFail($tarea->id);
        $cargada = Tarea::findOrFail($tarea->id)->cargarOcupacion();

        $this->assertSame([2, 1], [$conScope->plazas_ocupadas, $conScope->en_espera]);
        $this->assertSame([2, 1], [$cargada->plazas_ocupadas, $cargada->en_espera]);
    }

    private function ver(Tarea $tarea): TestResponse
    {
        return $this->actingAs($this->administrador)->getJson("/api/admin/tareas/{$tarea->id}");
    }

    /** @return list<string> */
    private function consultasAlVer(Tarea $tarea): array
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->ver($tarea)->assertOk();
        DB::disableQueryLog();

        return array_column(DB::getQueryLog(), 'query');
    }
}
