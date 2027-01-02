<?php

namespace Tests\Feature\Tareas;

use App\Models\Inscripcion;
use App\Models\Tarea;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * GET /api/tareas/ocupacion (obtenerOcupacion): recuentos, visibilidad, formato de ids y acceso.
 */
class ObtenerOcupacionTest extends TestCase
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

    public function test_devuelve_la_ocupacion_de_las_tareas_pedidas_por_id(): void
    {
        $llena = $this->publicada(['plazas_maximas' => 2]);
        Inscripcion::factory()->count(2)->create(['tarea_id' => $llena->id]);
        Inscripcion::factory()->enEspera()->create(['tarea_id' => $llena->id]);
        $this->publicada();
        $conPlazas = $this->publicada(['plazas_maximas' => 5]);
        Inscripcion::factory()->create(['tarea_id' => $conPlazas->id]);
        Inscripcion::factory()->cancelada()->create(['tarea_id' => $conPlazas->id]);

        $this->ocupacion("{$conPlazas->id},{$llena->id}")->assertOk()->assertExactJson(['data' => [
            ['id' => $llena->id, 'plazas_ocupadas' => 2, 'plazas_disponibles' => 0, 'en_espera' => 1],
            ['id' => $conPlazas->id, 'plazas_ocupadas' => 1, 'plazas_disponibles' => 4, 'en_espera' => 0],
        ]]);
    }

    public function test_ignora_las_tareas_que_no_son_visibles(): void
    {
        $publicada = $this->publicada();
        $borrador = Tarea::factory()->create();
        $eliminada = $this->publicada(['estado' => 'cancelada']);
        Inscripcion::factory()->para($eliminada, $this->miembro)->cancelada()->create();
        $eliminada->delete();
        $canceladaAjena = $this->publicada(['estado' => 'cancelada']);
        Inscripcion::factory()->cancelada()->create(['tarea_id' => $canceladaAjena->id]);
        $canceladaPropia = $this->publicada(['estado' => 'cancelada']);
        Inscripcion::factory()->para($canceladaPropia, $this->miembro)->cancelada()->create();

        $ids = [$publicada->id, $borrador->id, $eliminada->id, $canceladaAjena->id, $canceladaPropia->id, 9999];

        $this->ocupacion(implode(',', $ids))
            ->assertOk()
            ->assertJsonPath('data.*.id', [$publicada->id, $canceladaPropia->id]);
    }

    public function test_un_id_repetido_sale_una_vez_y_uno_enorme_se_ignora(): void
    {
        $tarea = $this->publicada();

        $this->ocupacion("{$tarea->id},{$tarea->id},99999999999999999999999")
            ->assertOk()
            ->assertJsonPath('data.*.id', [$tarea->id]);
    }

    public function test_admite_100_ids_y_rechaza_101(): void
    {
        $this->ocupacion(implode(',', range(1, 100)))->assertOk();

        $this->ocupacion(implode(',', range(1, 101)))
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors(['ids' => 'No se puede consultar la ocupación de más de 100 tareas a la vez.']);
    }

    #[DataProvider('idsNoValidos')]
    public function test_unos_ids_no_validos_responden_422(mixed $ids, string $mensaje): void
    {
        $this->ocupacion($ids)
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors(['ids' => $mensaje]);
    }

    /** @return array<string, array{mixed, string}> */
    public static function idsNoValidos(): array
    {
        $formato = 'El campo ids debe ser una lista de números separados por comas, como 1,2,3.';

        return [
            'sin ids' => [null, 'El campo ids es obligatorio.'],
            'vacío' => ['', 'El campo ids es obligatorio.'],
            'texto' => ['1,barra', $formato],
            'coma final' => ['1,2,', $formato],
            'con espacios' => ['1, 2', $formato],
            'negativo' => ['-1', $formato],
            'como lista' => [['1', '2'], $formato],
        ];
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->getJson('/api/tareas/ocupacion?ids=1')->assertUnauthorized();
    }

    private function ocupacion(mixed $ids): TestResponse
    {
        /* Arr::query() no incluye los valores null. */
        return $this->actingAs($this->miembro)->getJson('/api/tareas/ocupacion?'.Arr::query(['ids' => $ids]));
    }

    /** @param  array<string, mixed>  $datos */
    private function publicada(array $datos = []): Tarea
    {
        return Tarea::factory()->create(['estado' => 'publicada', ...$datos]);
    }
}
