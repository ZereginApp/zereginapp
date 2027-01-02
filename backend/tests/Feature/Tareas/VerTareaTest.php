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
 * GET /api/tareas/{tarea} (obtenerTarea): esquema, visibilidad, mi_inscripcion, motivos y acceso.
 * Los límites de cada regla se prueban en tests/Unit/Reglas.
 */
class VerTareaTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $miembro;

    private Tarea $tarea;

    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');

        $this->travelTo(Carbon::parse('2027-07-01 12:00:00'));
        $this->miembro = Usuario::factory()->create(['anio_ingreso' => 2020]);
        $this->tarea = $this->publicada(['titulo' => 'Barra de la txosna']);
    }

    public function test_devuelve_el_esquema_tarea_detalle(): void
    {
        $tipo = TipoTarea::factory()->create(['nombre' => 'Barra']);
        $neska = Categoria::factory()->create(['nombre' => 'neska']);
        $blusa = Categoria::factory()->create(['nombre' => 'blusa']);
        $this->miembro->update(['categoria_id' => $blusa->id]);
        $this->tarea->update([
            'tipo_tarea_id' => $tipo->id,
            'descripcion' => 'Servir en la barra.',
            'punto_encuentro' => 'Plaza de la Virgen Blanca',
            'instrucciones' => 'Traed el pañuelo.',
            'plazas_minimas' => 2,
            'plazas_maximas' => 6,
            'antiguedad_minima' => 3,
        ]);
        $this->tarea->categoriasPermitidas()->attach([$neska->id, $blusa->id]);

        $this->ver()->assertOk()->assertExactJson(['data' => [
            'id' => $this->tarea->id,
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
            'descripcion' => 'Servir en la barra.',
            'punto_encuentro' => 'Plaza de la Virgen Blanca',
            'instrucciones' => 'Traed el pañuelo.',
            'limite_inscripcion' => '2027-08-04T20:00:00+02:00',
            'limite_cancelacion' => '2027-08-05T12:00:00+02:00',
            'en_espera' => 0,
            'puede_inscribirse' => true,
            'motivos' => [],
            'responsable' => null,
        ]]);
    }

    /** El mismo 404 que un id que no existe: no revela que la tarea está ahí. */
    #[DataProvider('noVisibles')]
    public function test_una_tarea_que_no_puede_ver_responde_404(string $caso): void
    {
        match ($caso) {
            'borrador' => $this->tarea->update(['estado' => 'borrador']),
            'cancelada' => $this->tarea->update(['estado' => 'cancelada']),
            'eliminada' => $this->tarea->delete(),
        };
        /* Que haya otro inscrito no la hace visible. */
        Inscripcion::factory()->for($this->tarea)->cancelada()->create();

        $this->assert404($this->ver());
        $this->assert404($this->ver(Usuario::factory()->administrador()->create()));
    }

    /** @return array<string, array{string}> */
    public static function noVisibles(): array
    {
        return ['borrador' => ['borrador'], 'cancelada' => ['cancelada'], 'eliminada' => ['eliminada']];
    }

    /** Ni siquiera con inscripción, que el administrador puede haber añadido al borrador. */
    public function test_un_borrador_en_el_que_participa_tambien_responde_404(): void
    {
        $this->tarea->update(['estado' => 'borrador']);
        $this->inscribir();

        $this->assert404($this->ver());
    }

    #[DataProvider('idsInexistentes')]
    public function test_un_id_que_no_existe_responde_404(string $id): void
    {
        $this->assert404($this->actingAs($this->miembro)->getJson("/api/tareas/{$id}"));
    }

    /** @return array<string, array{string}> */
    public static function idsInexistentes(): array
    {
        return [
            'no existe' => ['9999'],
            'no cabe en un entero' => ['99999999999999999999999'],
        ];
    }

    /** MySQL leería "12abc" como 12: lo impide la restricción de la ruta. */
    public function test_un_id_seguido_de_letras_responde_404(): void
    {
        $this->assert404($this->actingAs($this->miembro)->getJson("/api/tareas/{$this->tarea->id}abc"));
    }

    public function test_una_cancelada_en_la_que_estaba_inscrito_se_ve_con_su_inscripcion(): void
    {
        $this->tarea->update(['estado' => 'cancelada']);
        $this->inscribir('cancelada');

        $this->ver()
            ->assertOk()
            ->assertJsonPath('data.estado', 'cancelada')
            ->assertJsonPath('data.mi_inscripcion', ['estado' => 'cancelada', 'posicion_espera' => null]);
        $this->assertMotivos(['tarea_no_publicada']);
    }

    #[DataProvider('inscripcionesActivas')]
    public function test_si_ya_esta_inscrito_solo_sale_ese_motivo(string $estado, ?int $posicion): void
    {
        Inscripcion::factory()->for($this->tarea)->enEspera()->create(['en_espera_desde' => now()->subDay()]);
        $this->inscribir($estado);
        /* También ha vencido el plazo, pero a quien ya está dentro no se le dice. */
        $this->travelTo(Carbon::parse('2027-08-04 20:00:01'));

        $this->ver()->assertOk()->assertJsonPath('data.mi_inscripcion', ['estado' => $estado, 'posicion_espera' => $posicion]);
        $this->assertMotivos(['ya_inscrito']);
    }

    /** @return array<string, array{string, int|null}> */
    public static function inscripcionesActivas(): array
    {
        return ['confirmada' => ['confirmada', null], 'en espera, detrás de otro' => ['en_espera', 2]];
    }

    public function test_quien_cancelo_puede_volver_a_inscribirse(): void
    {
        $this->inscribir('cancelada');

        $this->ver()->assertOk()->assertJsonPath('data.mi_inscripcion.estado', 'cancelada');
        $this->assertMotivos([]);
    }

    public function test_devuelve_todos_los_motivos_no_solo_el_primero(): void
    {
        $this->inscribir('confirmada', $this->publicada());
        Inscripcion::factory()->for($this->tarea)->create();
        $this->tarea->update(['antiguedad_minima' => 20, 'plazas_minimas' => 1, 'plazas_maximas' => 1, 'admite_lista_espera' => false]);
        $this->tarea->categoriasPermitidas()->attach(Categoria::factory()->create());
        $this->travelTo(Carbon::parse('2027-08-04 20:00:01'));

        $this->assertMotivos(['fuera_de_plazo', 'antiguedad_insuficiente', 'categoria_no_permitida', 'solapamiento', 'sin_plazas']);
    }

    public function test_llena_con_lista_de_espera_permite_inscribirse(): void
    {
        $this->tarea->update(['plazas_minimas' => 1, 'plazas_maximas' => 1]);
        Inscripcion::factory()->for($this->tarea)->create();
        Inscripcion::factory()->count(2)->for($this->tarea)->enEspera()->create();
        Inscripcion::factory()->for($this->tarea)->cancelada()->create();

        $this->ver()
            ->assertOk()
            ->assertJsonPath('data.plazas_disponibles', 0)
            ->assertJsonPath('data.en_espera', 2);
        $this->assertMotivos([]);
    }

    public function test_el_numero_de_consultas_no_depende_de_las_inscripciones(): void
    {
        $vacia = $this->consultasAlVer();

        $this->tarea->update(['plazas_maximas' => 20]);
        Inscripcion::factory()->count(5)->for($this->tarea)->create();
        Inscripcion::factory()->count(3)->for($this->tarea)->enEspera()->create();
        $this->tarea->categoriasPermitidas()->attach([$this->miembro->categoria_id, ...Categoria::factory()->count(2)->create()->modelKeys()]);

        $this->assertSame($vacia, $this->consultasAlVer());
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->getJson("/api/tareas/{$this->tarea->id}")->assertUnauthorized();
    }

    private function ver(?Usuario $usuario = null): TestResponse
    {
        return $this->actingAs($usuario ?? $this->miembro)->getJson("/api/tareas/{$this->tarea->id}");
    }

    /** @param  list<string>  $motivos */
    private function assertMotivos(array $motivos): void
    {
        $this->ver()
            ->assertOk()
            ->assertJsonPath('data.motivos', $motivos)
            ->assertJsonPath('data.puede_inscribirse', $motivos === []);
    }

    private function assert404(TestResponse $respuesta): void
    {
        $respuesta->assertNotFound()->assertExactJson(['message' => 'No se ha encontrado el recurso.']);
    }

    /**
     * Publicada, del 5 de agosto a las 22:30 a la 01:30, y con lista de espera.
     *
     * @param  array<string, mixed>  $datos
     */
    private function publicada(array $datos = []): Tarea
    {
        return Tarea::factory()->create([
            'estado' => 'publicada',
            'inicio' => '2027-08-05 22:30:00',
            'fin' => '2027-08-06 01:30:00',
            'limite_inscripcion' => '2027-08-04 20:00:00',
            'limite_cancelacion' => '2027-08-05 12:00:00',
            ...$datos,
        ]);
    }

    /** Inscribe al miembro de la sesión, por defecto en la tarea de la prueba. */
    private function inscribir(string $estado = 'confirmada', ?Tarea $tarea = null): void
    {
        $inscripcion = Inscripcion::factory()->para($tarea ?? $this->tarea, $this->miembro);

        match ($estado) {
            'confirmada' => $inscripcion->create(),
            'en_espera' => $inscripcion->enEspera()->create(),
            'cancelada' => $inscripcion->cancelada()->create(),
        };
    }

    private function consultasAlVer(): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->ver()->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }
}
