<?php

namespace Tests\Unit\Inscripciones;

use App\Models\Categoria;
use App\Models\Inscripcion;
use App\Models\Tarea;
use App\Services\Inscripciones;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Inscripciones::promocionar(): a quién confirma y a quién se salta (RF06.3). Desde dónde se llama se
 * prueba en cada operación.
 */
class PromocionarTest extends TestCase
{
    use RefreshDatabase;

    private Tarea $tarea;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2027-08-01 12:00:00'));
        $this->tarea = $this->publicada();
    }

    public function test_llena_todas_las_plazas_libres_por_orden_de_llegada(): void
    {
        Inscripcion::factory()->for($this->tarea)->create();
        /* La que llegó primero tiene el id más alto. */
        $tercera = $this->enEspera('2027-07-03 10:00:00');
        $segunda = $this->enEspera('2027-07-02 10:00:00');
        $primera = $this->enEspera('2027-07-01 10:00:00');

        $this->promocionar();

        foreach ([$primera, $segunda] as $promocionada) {
            $this->assertDatabaseHas('inscripciones', ['id' => $promocionada->id, 'estado' => 'confirmada', 'en_espera_desde' => null, 'cancelada_at' => null]);
        }
        $this->assertDatabaseHas('inscripciones', ['id' => $tercera->id, 'estado' => 'en_espera', 'en_espera_desde' => '2027-07-03 10:00:00']);
        $this->assertSame(3, $this->confirmadas());
    }

    public function test_si_llegaron_a_la_vez_va_primero_el_id_mas_bajo(): void
    {
        $this->tarea->update(['plazas_maximas' => 1]);
        $primera = $this->enEspera('2027-07-01 10:00:00');
        $segunda = $this->enEspera('2027-07-01 10:00:00');

        $this->promocionar();

        $this->assertEstados(['confirmada', 'en_espera'], $primera, $segunda);
    }

    public function test_se_salta_a_quien_tiene_un_solapamiento_y_sigue_en_espera(): void
    {
        $this->tarea->update(['plazas_maximas' => 1]);
        $conSolapamiento = $this->enEspera('2027-07-01 10:00:00');
        Inscripcion::factory()->para($this->publicada(), $conSolapamiento->usuario)->create();
        $siguiente = $this->enEspera('2027-07-02 10:00:00');

        $this->promocionar();

        $this->assertEstados(['en_espera', 'confirmada'], $conSolapamiento, $siguiente);
        $this->assertDatabaseHas('inscripciones', ['id' => $conSolapamiento->id, 'en_espera_desde' => '2027-07-01 10:00:00']);
    }

    /** Solo se vuelve a comprobar el solapamiento. */
    #[DataProvider('loQueNoSeMira')]
    public function test_lo_demas_no_impide_la_promocion(string $caso): void
    {
        $inscripcion = $this->enEspera('2027-07-01 10:00:00');
        match ($caso) {
            'plazo de inscripción' => $this->travelTo(Carbon::parse('2027-08-05 08:00:00')),
            'antigüedad' => $this->tarea->update(['antiguedad_minima' => 50]),
            'categoría' => $this->tarea->categoriasPermitidas()->attach(Categoria::factory()->create()),
            'lista de espera desactivada' => $this->tarea->update(['admite_lista_espera' => false]),
            'borrador' => $this->tarea->update(['estado' => 'borrador']),
            'en espera en otra que se solapa' => Inscripcion::factory()->para($this->publicada(), $inscripcion->usuario)->enEspera()->create(),
        };

        $this->promocionar();

        $this->assertEstados(['confirmada'], $inscripcion);
    }

    /** @return array<string, array{string}> */
    public static function loQueNoSeMira(): array
    {
        $casos = ['plazo de inscripción', 'antigüedad', 'categoría', 'lista de espera desactivada', 'borrador', 'en espera en otra que se solapa'];

        return array_combine($casos, array_map(fn (string $caso) => [$caso], $casos));
    }

    #[DataProvider('sinPromocion')]
    public function test_no_promociona_si_ha_empezado_esta_cancelada_o_esta_llena(string $caso): void
    {
        $inscripcion = $this->enEspera('2027-07-01 10:00:00');
        match ($caso) {
            'empieza ahora' => $this->travelTo(Carbon::parse('2027-08-05 10:00:00')),
            'cancelada' => $this->tarea->update(['estado' => 'cancelada']),
            'llena' => Inscripcion::factory()->count(3)->for($this->tarea)->create(),
            /* No debería pasar, pero tampoco se empeora. */
            'más confirmados que plazas' => Inscripcion::factory()->count(4)->for($this->tarea)->create(),
        };

        $this->promocionar();

        $this->assertEstados(['en_espera'], $inscripcion);
    }

    /** @return array<string, array{string}> */
    public static function sinPromocion(): array
    {
        return [
            'empieza ahora' => ['empieza ahora'],
            'cancelada' => ['cancelada'],
            'llena' => ['llena'],
            'más confirmados que plazas' => ['más confirmados que plazas'],
        ];
    }

    public function test_un_segundo_antes_de_empezar_todavia_promociona(): void
    {
        $inscripcion = $this->enEspera('2027-07-01 10:00:00');
        $this->travelTo(Carbon::parse('2027-08-05 09:59:59'));

        $this->promocionar();

        $this->assertEstados(['confirmada'], $inscripcion);
    }

    public function test_no_toca_las_canceladas_ni_las_de_otras_tareas(): void
    {
        $cancelada = Inscripcion::factory()->for($this->tarea)->cancelada()->create();
        $deOtra = Inscripcion::factory()->for($this->publicada())->enEspera()->create();

        $this->promocionar();

        $this->assertEstados(['cancelada', 'en_espera'], $cancelada, $deOtra);
    }

    private function promocionar(): void
    {
        app(Inscripciones::class)->promocionar($this->tarea);
    }

    private function enEspera(string $desde): Inscripcion
    {
        return Inscripcion::factory()->for($this->tarea)->enEspera()->create(['en_espera_desde' => $desde]);
    }

    private function confirmadas(): int
    {
        return $this->tarea->inscripciones()->where('estado', 'confirmada')->count();
    }

    /** @param  list<string>  $estados */
    private function assertEstados(array $estados, Inscripcion ...$inscripciones): void
    {
        $this->assertSame($estados, array_map(fn (Inscripcion $inscripcion) => $inscripcion->fresh()->estado->value, $inscripciones));
    }

    /** Publicada, el 5 de agosto de 10:00 a 14:00, con tres plazas. */
    private function publicada(): Tarea
    {
        return Tarea::factory()->create([
            'estado' => 'publicada',
            'inicio' => '2027-08-05 10:00:00',
            'fin' => '2027-08-05 14:00:00',
            'limite_inscripcion' => '2027-08-04 20:00:00',
            'limite_cancelacion' => '2027-08-05 08:00:00',
            'plazas_minimas' => 1,
            'plazas_maximas' => 3,
        ]);
    }
}
