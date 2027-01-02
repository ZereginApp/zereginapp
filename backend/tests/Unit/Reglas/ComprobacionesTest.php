<?php

namespace Tests\Unit\Reglas;

use App\Enums\CodigoRegla;
use App\Models\Categoria;
use App\Models\Inscripcion;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Services\Reglas\AntiguedadSuficiente;
use App\Services\Reglas\CategoriaPermitida;
use App\Services\Reglas\Comprobacion;
use App\Services\Reglas\DentroDePlazo;
use App\Services\Reglas\HayPlazas;
use App\Services\Reglas\MiembroActivo;
use App\Services\Reglas\NoInscrito;
use App\Services\Reglas\SinSolapamiento;
use App\Services\Reglas\TareaPublicada;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Cada regla de inscripción por separado (RF05.2), con sus límites.
 */
class ComprobacionesTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $miembro;

    private Tarea $tarea;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2027-07-01 12:00:00'));
        $this->miembro = Usuario::factory()->create(['anio_ingreso' => 2020]);
        $this->tarea = $this->crearTarea('2027-08-05 10:00:00', '2027-08-05 12:00:00');
    }

    #[DataProvider('estadosDeTarea')]
    public function test_tarea_publicada(string $estado, ?CodigoRegla $esperado): void
    {
        $this->tarea->update(['estado' => $estado]);

        $this->assertRegla($esperado, new TareaPublicada);
    }

    /** @return array<string, array{string, CodigoRegla|null}> */
    public static function estadosDeTarea(): array
    {
        return [
            'publicada' => ['publicada', null],
            'borrador' => ['borrador', CodigoRegla::TareaNoPublicada],
            'cancelada' => ['cancelada', CodigoRegla::TareaNoPublicada],
        ];
    }

    #[DataProvider('momentosDelPlazo')]
    public function test_dentro_de_plazo(string $momento, ?CodigoRegla $esperado): void
    {
        $this->tarea->update(['limite_inscripcion' => '2027-08-04 20:00:00']);
        $this->travelTo(Carbon::parse($momento));

        $this->assertRegla($esperado, new DentroDePlazo);
    }

    /** @return array<string, array{string, CodigoRegla|null}> */
    public static function momentosDelPlazo(): array
    {
        return [
            'un segundo antes' => ['2027-08-04 19:59:59', null],
            'en el límite exacto' => ['2027-08-04 20:00:00', null],
            'vencido por un segundo' => ['2027-08-04 20:00:01', CodigoRegla::FueraDePlazo],
        ];
    }

    #[DataProvider('antiguedades')]
    public function test_antiguedad_suficiente(?int $minima, int $anioIngreso, ?CodigoRegla $esperado): void
    {
        /* En 2026, para que se distinga del año de la tarea, que es 2027. */
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00'));
        $this->tarea->update(['antiguedad_minima' => $minima]);
        $this->miembro->update(['anio_ingreso' => $anioIngreso]);

        $this->assertRegla($esperado, new AntiguedadSuficiente);
    }

    /** @return array<string, array{int|null, int, CodigoRegla|null}> */
    public static function antiguedades(): array
    {
        return [
            'la mínima justa en el año de la tarea' => [3, 2024, null],
            'un año menos' => [3, 2025, CodigoRegla::AntiguedadInsuficiente],
            'sin requisito' => [null, 2027, null],
            'mínima cero' => [0, 2027, null],
        ];
    }

    /** La tarea empieza en 2027 y acaba en 2028: cuenta el año de inicio. */
    public function test_la_antiguedad_usa_el_anio_de_inicio_en_nochevieja(): void
    {
        $this->tarea = $this->crearTarea('2027-12-31 23:00:00', '2028-01-01 02:00:00', ['antiguedad_minima' => 3]);
        $this->miembro->update(['anio_ingreso' => 2025]);

        $this->assertRegla(CodigoRegla::AntiguedadInsuficiente, new AntiguedadSuficiente);
    }

    public function test_categoria_permitida(): void
    {
        $this->assertRegla(null, new CategoriaPermitida);

        $this->tarea->categoriasPermitidas()->attach(Categoria::factory()->create());
        $this->assertRegla(CodigoRegla::CategoriaNoPermitida, new CategoriaPermitida);

        $this->tarea->categoriasPermitidas()->attach($this->miembro->categoria_id);
        $this->assertRegla(null, new CategoriaPermitida);
    }

    /** La tarea es de 10:00 a 12:00. */
    #[DataProvider('horarios')]
    public function test_sin_solapamiento(string $inicio, string $fin, ?CodigoRegla $esperado): void
    {
        Inscripcion::factory()->para($this->crearTarea($inicio, $fin), $this->miembro)->create();

        $this->assertRegla($esperado, new SinSolapamiento);
    }

    /** @return array<string, array{string, string, CodigoRegla|null}> */
    public static function horarios(): array
    {
        return [
            'acaba cuando empieza esta' => ['2027-08-05 08:00:00', '2027-08-05 10:00:00', null],
            'empieza a las 12:00 exactas' => ['2027-08-05 12:00:00', '2027-08-05 14:00:00', null],
            'se cruza un segundo al principio' => ['2027-08-05 08:00:00', '2027-08-05 10:00:01', CodigoRegla::Solapamiento],
            'se cruza un segundo al final' => ['2027-08-05 11:59:59', '2027-08-05 14:00:00', CodigoRegla::Solapamiento],
            'el mismo horario' => ['2027-08-05 10:00:00', '2027-08-05 12:00:00', CodigoRegla::Solapamiento],
            'contenida en esta' => ['2027-08-05 10:30:00', '2027-08-05 11:00:00', CodigoRegla::Solapamiento],
            'contiene a esta' => ['2027-08-05 09:00:00', '2027-08-05 13:00:00', CodigoRegla::Solapamiento],
            'el mismo horario otro día' => ['2027-08-06 10:00:00', '2027-08-06 12:00:00', null],
        ];
    }

    /** La tarea va de las 23:00 del día 5 a las 02:00 del 6. */
    #[DataProvider('horariosNocturnos')]
    public function test_solapamiento_con_una_tarea_que_cruza_la_medianoche(string $inicio, string $fin, ?CodigoRegla $esperado): void
    {
        $this->tarea = $this->crearTarea('2027-08-05 23:00:00', '2027-08-06 02:00:00');
        Inscripcion::factory()->para($this->crearTarea($inicio, $fin), $this->miembro)->create();

        $this->assertRegla($esperado, new SinSolapamiento);
    }

    /** @return array<string, array{string, string, CodigoRegla|null}> */
    public static function horariosNocturnos(): array
    {
        return [
            'de madrugada, al día siguiente' => ['2027-08-06 01:00:00', '2027-08-06 03:00:00', CodigoRegla::Solapamiento],
            'otra que también cruza la medianoche' => ['2027-08-05 22:00:00', '2027-08-06 01:00:00', CodigoRegla::Solapamiento],
            'empieza al acabar esta' => ['2027-08-06 02:00:00', '2027-08-06 04:00:00', null],
            'de madrugada, el mismo día en que empieza' => ['2027-08-05 01:00:00', '2027-08-05 03:00:00', null],
        ];
    }

    public function test_solo_se_solapan_las_confirmadas_del_miembro_en_tareas_vigentes(): void
    {
        $enEspera = $this->crearTarea('2027-08-05 10:00:00', '2027-08-05 12:00:00');
        $dejada = $this->crearTarea('2027-08-05 10:00:00', '2027-08-05 12:00:00');
        $ajena = $this->crearTarea('2027-08-05 10:00:00', '2027-08-05 12:00:00');
        /* Con una confirmada, que la aplicación no permite, para que solo decida el estado de la tarea. */
        $cancelada = $this->crearTarea('2027-08-05 10:00:00', '2027-08-05 12:00:00', ['estado' => 'cancelada']);
        $eliminada = $this->crearTarea('2027-08-05 10:00:00', '2027-08-05 12:00:00');

        Inscripcion::factory()->para($enEspera, $this->miembro)->enEspera()->create();
        Inscripcion::factory()->para($dejada, $this->miembro)->cancelada()->create();
        Inscripcion::factory()->para($ajena, Usuario::factory()->create())->create();
        Inscripcion::factory()->para($cancelada, $this->miembro)->create();
        Inscripcion::factory()->para($eliminada, $this->miembro)->create();
        $eliminada->delete();

        $this->assertRegla(null, new SinSolapamiento);
    }

    public function test_un_borrador_en_el_que_ya_participa_tambien_se_solapa(): void
    {
        $borrador = $this->crearTarea('2027-08-05 11:00:00', '2027-08-05 13:00:00', ['estado' => 'borrador']);
        Inscripcion::factory()->para($borrador, $this->miembro)->create();

        $this->assertRegla(CodigoRegla::Solapamiento, new SinSolapamiento);
    }

    public function test_una_tarea_no_se_solapa_consigo_misma(): void
    {
        Inscripcion::factory()->para($this->tarea, $this->miembro)->create();

        $this->assertRegla(null, new SinSolapamiento);
    }

    public function test_no_inscrito(): void
    {
        Inscripcion::factory()->para($this->tarea, Usuario::factory()->create())->create();
        $this->assertRegla(null, new NoInscrito);

        $inscripcion = Inscripcion::factory()->para($this->tarea, $this->miembro)->create();
        $this->assertRegla(CodigoRegla::YaInscrito, new NoInscrito);

        $inscripcion->update(['estado' => 'en_espera', 'en_espera_desde' => now()]);
        $this->assertRegla(CodigoRegla::YaInscrito, new NoInscrito);

        $inscripcion->cancelar();
        $this->assertRegla(null, new NoInscrito);
    }

    public function test_hay_plazas(): void
    {
        $this->tarea->update(['plazas_minimas' => 1, 'plazas_maximas' => 2, 'admite_lista_espera' => false]);
        Inscripcion::factory()->for($this->tarea)->create();
        Inscripcion::factory()->for($this->tarea)->enEspera()->create();
        Inscripcion::factory()->for($this->tarea)->cancelada()->create();
        $this->assertRegla(null, new HayPlazas);

        Inscripcion::factory()->for($this->tarea)->create();
        $this->assertRegla(CodigoRegla::SinPlazas, new HayPlazas);

        $this->tarea->update(['admite_lista_espera' => true]);
        $this->assertRegla(null, new HayPlazas);
    }

    public function test_miembro_activo(): void
    {
        $this->assertRegla(null, new MiembroActivo);

        $this->miembro->update(['fecha_baja' => now()]);
        $this->assertRegla(CodigoRegla::UsuarioDeBaja, new MiembroActivo);
    }

    private function assertRegla(?CodigoRegla $esperado, Comprobacion $comprobacion): void
    {
        $this->assertSame($esperado, $comprobacion->comprobar($this->tarea, $this->miembro)?->codigo);
    }

    /** @param  array<string, mixed>  $datos */
    private function crearTarea(string $inicio, string $fin, array $datos = []): Tarea
    {
        return Tarea::factory()->create([
            'estado' => 'publicada',
            'inicio' => $inicio,
            'fin' => $fin,
            'limite_inscripcion' => $inicio,
            'limite_cancelacion' => $inicio,
            ...$datos,
        ]);
    }
}
