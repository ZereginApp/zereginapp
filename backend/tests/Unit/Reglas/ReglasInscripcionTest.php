<?php

namespace Tests\Unit\Reglas;

use App\Enums\CodigoRegla;
use App\Models\Categoria;
use App\Models\Inscripcion;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Services\ReglasInscripcion;
use App\Support\Regla;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * El servicio que reúne las reglas de inscripción, y cuáles puede saltarse un administrador.
 */
class ReglasInscripcionTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $miembro;

    private Tarea $tarea;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2027-07-01 12:00:00'));
        $this->miembro = Usuario::factory()->create(['anio_ingreso' => 2020]);
        $this->tarea = Tarea::factory()->create([
            'estado' => 'publicada',
            'inicio' => '2027-08-05 10:00:00',
            'fin' => '2027-08-05 12:00:00',
            'limite_inscripcion' => '2027-08-04 20:00:00',
            'limite_cancelacion' => '2027-08-05 08:00:00',
        ]);
    }

    public function test_si_cumple_todas_devuelve_una_lista_vacia(): void
    {
        $this->assertSame([], $this->codigos());
    }

    public function test_devuelve_todas_las_incumplidas_no_solo_la_primera(): void
    {
        $this->incumplirTodas();

        $this->assertSame([
            'usuario_de_baja',
            'tarea_no_publicada',
            'fuera_de_plazo',
            'antiguedad_insuficiente',
            'categoria_no_permitida',
            'solapamiento',
            'sin_plazas',
        ], $this->codigos());
    }

    #[DataProvider('estadosActivos')]
    public function test_ya_inscrito_es_la_unica_que_se_devuelve(string $estado): void
    {
        $this->incumplirTodas();
        $inscripcion = Inscripcion::factory()->para($this->tarea, $this->miembro);
        $estado === 'en_espera' ? $inscripcion->enEspera()->create() : $inscripcion->create();

        $this->assertSame(['ya_inscrito'], $this->codigos());
    }

    /** @return array<string, array{string}> */
    public static function estadosActivos(): array
    {
        return ['confirmada' => ['confirmada'], 'en espera' => ['en_espera']];
    }

    public function test_solo_consulta_no_guarda_nada(): void
    {
        $this->incumplirTodas();
        DB::enableQueryLog();

        $this->codigos();

        foreach (DB::getQueryLog() as $consulta) {
            $this->assertStringStartsWith('select', $consulta['query']);
        }
        $this->assertFalse($this->tarea->isDirty());
        $this->assertFalse($this->miembro->isDirty());
    }

    public function test_el_administrador_puede_saltarse_todas_menos_el_cupo_ya_inscrito_y_la_baja(): void
    {
        $this->incumplirTodas();

        $noConfirmables = array_values(array_filter(
            $this->incumplidas(),
            fn (Regla $regla) => ! $regla->codigo->esConfirmable(),
        ));

        $this->assertSame(
            [CodigoRegla::UsuarioDeBaja, CodigoRegla::SinPlazas],
            array_column($noConfirmables, 'codigo'),
        );
        $this->assertFalse(CodigoRegla::YaInscrito->esConfirmable());
    }

    /** Deja la tarea y al miembro incumpliendo todas las reglas menos ya_inscrito. */
    private function incumplirTodas(): void
    {
        $otra = Tarea::factory()->create([
            'estado' => 'publicada',
            'inicio' => '2027-08-05 11:00:00',
            'fin' => '2027-08-05 13:00:00',
            'limite_inscripcion' => '2027-08-04 20:00:00',
            'limite_cancelacion' => '2027-08-05 08:00:00',
        ]);
        Inscripcion::factory()->para($otra, $this->miembro)->create();
        Inscripcion::factory()->for($this->tarea)->create();

        $this->tarea->update([
            'estado' => 'borrador',
            'antiguedad_minima' => 20,
            'plazas_minimas' => 1,
            'plazas_maximas' => 1,
            'admite_lista_espera' => false,
        ]);
        $this->tarea->categoriasPermitidas()->attach(Categoria::factory()->create());
        $this->miembro->update(['fecha_baja' => now()]);
        $this->travelTo(Carbon::parse('2027-08-04 20:00:01'));
    }

    /** @return list<Regla> */
    private function incumplidas(): array
    {
        return $this->app->make(ReglasInscripcion::class)->incumplidas($this->tarea, $this->miembro);
    }

    /** @return list<string> */
    private function codigos(): array
    {
        return array_map(fn (Regla $regla) => $regla->codigo->value, $this->incumplidas());
    }
}
