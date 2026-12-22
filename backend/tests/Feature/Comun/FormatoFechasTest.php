<?php

namespace Tests\Feature\Comun;

use App\Models\Tarea;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Las fechas de la API salen en ISO 8601 con el desfase de Madrid, tanto desde un resource como
 * desde toArray() del modelo.
 */
class FormatoFechasTest extends TestCase
{
    #[DataProvider('fechas')]
    public function test_un_resource_devuelve_las_fechas_con_el_desfase_de_madrid(string $guardada, string $esperada): void
    {
        $tarea = $this->tareaQueEmpiezaEl($guardada);

        /* Como los resources del proyecto: la fecha tal cual, sin formatear. */
        $resource = new class($tarea) extends JsonResource
        {
            public function toArray($request): array
            {
                return ['inicio' => $this->inicio];
            }
        };

        TestResponse::fromBaseResponse($resource->response())->assertJsonPath('data.inicio', $esperada);
    }

    #[DataProvider('fechas')]
    public function test_to_array_devuelve_las_fechas_con_el_desfase_de_madrid(string $guardada, string $esperada): void
    {
        $this->assertSame($esperada, $this->tareaQueEmpiezaEl($guardada)->toArray()['inicio']);
    }

    /** @return array<string, array{string, string}> */
    public static function fechas(): array
    {
        return [
            'verano' => ['2027-08-05 10:00:00', '2027-08-05T10:00:00+02:00'],
            'invierno' => ['2027-01-15 10:00:00', '2027-01-15T10:00:00+01:00'],
        ];
    }

    public function test_una_fecha_de_otra_zona_sale_en_hora_de_madrid_sin_modificar_el_original(): void
    {
        $fecha = Carbon::parse('2027-08-05T08:00:00Z');

        $this->assertSame('"2027-08-05T10:00:00+02:00"', json_encode($fecha));
        $this->assertSame('2027-08-05T08:00:00+00:00', $fecha->format(DATE_ATOM));
    }

    /** Una tarea con la fecha como llega de la base de datos: hora de Madrid, sin desfase. */
    private function tareaQueEmpiezaEl(string $guardada): Tarea
    {
        return (new Tarea)->setRawAttributes(['inicio' => $guardada]);
    }
}
