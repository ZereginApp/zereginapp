<?php

namespace Tests\Feature\Participantes;

use App\Models\Categoria;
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
 * GET /api/admin/tareas/{tarea}/participantes (listarParticipantes): esquema, orden, qué
 * inscripciones salen, estados de la tarea, 404 y acceso.
 */
class ListarParticipantesTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $administrador;

    private Tarea $tarea;

    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');

        /* El año anterior al de la tarea: la antigüedad no es la misma en los dos. */
        $this->travelTo(Carbon::parse('2026-12-01 12:00:00'));
        $this->administrador = Usuario::factory()->administrador()->create();
        $this->tarea = Tarea::factory()->create([
            'estado' => 'publicada',
            'inicio' => Carbon::parse('2027-08-05 10:00:00'),
            'fin' => Carbon::parse('2027-08-05 12:00:00'),
            'limite_inscripcion' => Carbon::parse('2027-08-04 10:00:00'),
            'limite_cancelacion' => Carbon::parse('2027-08-04 10:00:00'),
        ]);
    }

    public function test_devuelve_el_esquema_participante(): void
    {
        $blusa = Categoria::factory()->create(['nombre' => 'blusa']);
        $ane = Usuario::factory()->enCategoria($blusa)->create(['nombre' => 'Ane', 'apellidos' => 'Ruiz', 'anio_ingreso' => 2020]);
        $jon = Usuario::factory()->enCategoria($blusa)->create(['nombre' => 'Jon', 'apellidos' => 'Vega', 'anio_ingreso' => 2025]);
        $confirmada = Inscripcion::factory()->para($this->tarea, $ane)->creadaPorAdmin($this->administrador)->create();
        $enEspera = Inscripcion::factory()->para($this->tarea, $jon)->enEspera()->create();

        $this->listar()->assertOk()->assertExactJson(['data' => [
            'confirmados' => [[
                'inscripcion_id' => $confirmada->id,
                'usuario' => [
                    'id' => $ane->id,
                    'nombre' => 'Ane',
                    'apellidos' => 'Ruiz',
                    'categoria' => ['id' => $blusa->id, 'nombre' => 'blusa'],
                    'antiguedad' => 7,
                ],
                'estado' => 'confirmada',
                'origen' => 'admin',
                'posicion_espera' => null,
                'created_at' => '2026-12-01T12:00:00+01:00',
            ]],
            'en_espera' => [[
                'inscripcion_id' => $enEspera->id,
                'usuario' => [
                    'id' => $jon->id,
                    'nombre' => 'Jon',
                    'apellidos' => 'Vega',
                    'categoria' => ['id' => $blusa->id, 'nombre' => 'blusa'],
                    'antiguedad' => 2,
                ],
                'estado' => 'en_espera',
                'origen' => 'usuario',
                'posicion_espera' => 1,
                'created_at' => '2026-12-01T12:00:00+01:00',
            ]],
        ]]);
    }

    public function test_la_antiguedad_es_la_del_anio_de_la_tarea_y_no_la_del_perfil(): void
    {
        $miembro = Usuario::factory()->create(['anio_ingreso' => 2024]);
        Inscripcion::factory()->para($this->tarea, $miembro)->create();

        $this->listar()->assertOk()->assertJsonPath('data.confirmados.0.usuario.antiguedad', 3);
        $this->getJson("/api/admin/usuarios/{$miembro->id}")->assertOk()->assertJsonPath('data.antiguedad', 2);
    }

    /** Las del mismo segundo, por id. */
    public function test_ordena_los_confirmados_por_fecha_de_inscripcion(): void
    {
        $ultima = $this->confirmada('2026-11-03 10:00:00');
        $empateA = $this->confirmada('2026-11-02 10:00:00');
        $empateB = $this->confirmada('2026-11-02 10:00:00');
        $primera = $this->confirmada('2026-11-01 10:00:00');

        $this->assertInscripciones([$primera, $empateA, $empateB, $ultima], 'confirmados');
    }

    /** Por la llegada a la lista, aunque las fechas de inscripción digan otra cosa. */
    public function test_ordena_la_lista_de_espera_por_posicion(): void
    {
        $tercera = $this->enEspera('2026-11-03 10:00:00', '2026-11-01 10:00:00');
        $empateA = $this->enEspera('2026-11-02 10:00:00', '2026-11-05 10:00:00');
        $empateB = $this->enEspera('2026-11-02 10:00:00', '2026-11-04 10:00:00');

        $this->assertInscripciones([$empateA, $empateB, $tercera], 'en_espera')
            ->assertJsonPath('data.en_espera.*.posicion_espera', [1, 2, 3]);
    }

    /** Quien cancela y vuelve pierde su sitio: cuenta la fecha en que se reactiva. */
    public function test_quien_se_vuelve_a_inscribir_sale_el_ultimo(): void
    {
        $miembro = Usuario::factory()->create();
        $reactivada = Inscripcion::factory()->para($this->tarea, $miembro)->cancelada()->create(['created_at' => '2026-11-01 10:00:00']);
        $otra = $this->confirmada('2026-11-02 10:00:00');

        $this->actingAs($miembro)->postJson("/api/tareas/{$this->tarea->id}/inscripcion")->assertCreated();

        $this->assertInscripciones([$otra, $reactivada], 'confirmados')
            ->assertJsonPath('data.confirmados.1.created_at', '2026-12-01T12:00:00+01:00');
    }

    public function test_no_salen_las_canceladas_ni_las_de_otras_tareas(): void
    {
        $confirmada = $this->confirmada('2026-11-01 10:00:00');
        $enEspera = $this->enEspera('2026-11-02 10:00:00', '2026-11-02 10:00:00');
        Inscripcion::factory()->for($this->tarea)->cancelada()->create();
        Inscripcion::factory()->create();
        Inscripcion::factory()->enEspera()->create();

        $this->assertInscripciones([$confirmada], 'confirmados');
        $this->assertInscripciones([$enEspera], 'en_espera');
    }

    /** Un administrador puede añadir participantes a un borrador. */
    public function test_funciona_en_un_borrador(): void
    {
        $this->tarea->update(['estado' => 'borrador']);
        $confirmada = $this->confirmada('2026-11-01 10:00:00');

        $this->assertInscripciones([$confirmada], 'confirmados');
    }

    public function test_una_tarea_cancelada_devuelve_las_dos_listas_vacias(): void
    {
        $this->confirmada('2026-11-01 10:00:00');
        $this->enEspera('2026-11-02 10:00:00', '2026-11-02 10:00:00');
        $this->actingAs($this->administrador)
            ->postJson("/api/admin/tareas/{$this->tarea->id}/cancelar", ['motivo' => 'Llueve.'])
            ->assertOk();

        $this->listar()->assertOk()->assertExactJson(['data' => ['confirmados' => [], 'en_espera' => []]]);
    }

    public function test_sin_participantes_devuelve_las_dos_listas_vacias(): void
    {
        $this->listar()->assertOk()->assertExactJson(['data' => ['confirmados' => [], 'en_espera' => []]]);
    }

    public function test_el_numero_de_consultas_no_depende_de_los_participantes(): void
    {
        Inscripcion::factory()->for($this->tarea)->create();
        $conUno = $this->consultasAlListar();

        Inscripcion::factory()->count(4)->for($this->tarea)->create();
        Inscripcion::factory()->count(3)->for($this->tarea)->enEspera()->create();

        $this->assertSame($conUno, $this->consultasAlListar());
    }

    public function test_una_tarea_eliminada_responde_404(): void
    {
        $this->tarea->delete();

        $this->listar()->assertNotFound()->assertExactJson(['message' => 'No se ha encontrado el recurso.']);
    }

    /** También con un id que no existe: el rol se comprueba antes de buscar la tarea. */
    #[DataProvider('idsDeTarea')]
    public function test_un_miembro_recibe_403(bool $existe): void
    {
        $id = $existe ? $this->tarea->id : 9999;

        $this->actingAs(Usuario::factory()->create())->getJson("/api/admin/tareas/{$id}/participantes")->assertForbidden();
    }

    /** @return array<string, array{bool}> */
    public static function idsDeTarea(): array
    {
        return ['la tarea existe' => [true], 'la tarea no existe' => [false]];
    }

    public function test_un_id_que_no_existe_responde_404(): void
    {
        $this->actingAs($this->administrador)->getJson('/api/admin/tareas/9999/participantes')->assertNotFound();
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->getJson("/api/admin/tareas/{$this->tarea->id}/participantes")->assertUnauthorized();
    }

    private function listar(): TestResponse
    {
        return $this->actingAs($this->administrador)->getJson("/api/admin/tareas/{$this->tarea->id}/participantes");
    }

    /** @param  list<Inscripcion>  $inscripciones  En el orden esperado. */
    private function assertInscripciones(array $inscripciones, string $lista): TestResponse
    {
        $respuesta = $this->listar()->assertOk();
        $this->assertSame(array_column($inscripciones, 'id'), $respuesta->json("data.{$lista}.*.inscripcion_id"));

        return $respuesta;
    }

    private function confirmada(string $fecha): Inscripcion
    {
        return Inscripcion::factory()->for($this->tarea)->create(['created_at' => $fecha]);
    }

    private function enEspera(string $desde, string $fecha): Inscripcion
    {
        return Inscripcion::factory()->for($this->tarea)->enEspera()->create(['en_espera_desde' => $desde, 'created_at' => $fecha]);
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
