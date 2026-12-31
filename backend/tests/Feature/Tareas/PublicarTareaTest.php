<?php

namespace Tests\Feature\Tareas;

use App\Models\Inscripcion;
use App\Models\Tarea;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * POST /api/admin/tareas/{tarea}/publicar (publicarTarea): estados, inicio pasado y acceso.
 */
class PublicarTareaTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $administrador;

    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');

        $this->travelTo(Carbon::parse('2027-07-01 12:00:00'));
        $this->administrador = Usuario::factory()->administrador()->create();
    }

    public function test_un_borrador_pasa_a_publicada_y_no_cambia_nada_mas(): void
    {
        $tarea = $this->tareaQueEmpiezaEl('2027-08-05 10:00:00');
        $antes = $this->fila($tarea);

        $publicada = $this->publicar($tarea)->assertOk()->assertJsonPath('data.estado', 'publicada')->json();

        $this->assertSame([...$antes, 'estado' => 'publicada'], $this->fila($tarea));
        /* El mismo esquema TareaDetalle que al ver la tarea. */
        $this->getJson("/api/admin/tareas/{$tarea->id}")->assertOk()->assertExactJson($publicada);
    }

    /** El administrador puede haber añadido participantes antes de publicarla. */
    public function test_conserva_las_inscripciones_del_borrador(): void
    {
        $tarea = $this->tareaQueEmpiezaEl('2027-08-05 10:00:00');
        Inscripcion::factory()->create(['tarea_id' => $tarea->id]);

        $this->publicar($tarea)->assertOk()->assertJsonPath('data.plazas_ocupadas', 1);
    }

    /** Ya ha empezado: el error de estado sale antes que tarea_pasada. */
    #[DataProvider('estadosNoPublicables')]
    public function test_solo_se_publica_un_borrador(string $estado, string $codigo, string $mensaje): void
    {
        $tarea = $this->tareaQueEmpiezaEl('2027-07-01 10:00:00', ['estado' => $estado]);

        $this->publicar($tarea)->assertUnprocessable()->assertExactJson(['message' => $mensaje, 'codigo' => $codigo]);

        $this->assertSame($estado, $tarea->fresh()->estado->value);
    }

    /** @return array<string, array{string, string, string}> */
    public static function estadosNoPublicables(): array
    {
        return [
            'publicada' => ['publicada', 'tarea_no_borrador', 'La tarea ya está publicada.'],
            'cancelada' => ['cancelada', 'tarea_cancelada', 'Una tarea cancelada no se puede volver a publicar.'],
        ];
    }

    #[DataProvider('iniciosPasados')]
    public function test_un_borrador_que_ya_ha_empezado_no_se_publica(string $inicio): void
    {
        $tarea = $this->tareaQueEmpiezaEl($inicio);

        $this->publicar($tarea)->assertUnprocessable()->assertExactJson([
            'message' => 'El inicio de la tarea ya ha pasado. Cámbialo antes de publicarla.',
            'codigo' => 'tarea_pasada',
        ]);

        $this->assertSame('borrador', $tarea->fresh()->estado->value);
    }

    /** @return array<string, array{string}> */
    public static function iniciosPasados(): array
    {
        return [
            'empieza ahora mismo' => ['2027-07-01 12:00:00'],
            'empezó ayer' => ['2027-06-30 12:00:00'],
        ];
    }

    /** Su límite de inscripción ya ha vencido, y eso no impide publicarla. */
    public function test_se_publica_hasta_un_segundo_antes_de_empezar(): void
    {
        $this->publicar($this->tareaQueEmpiezaEl('2027-07-01 12:00:01'))
            ->assertOk()
            ->assertJsonPath('data.estado', 'publicada');
    }

    public function test_un_id_que_no_existe_responde_404(): void
    {
        $this->actingAs($this->administrador)->postJson('/api/admin/tareas/9999/publicar')->assertNotFound();
    }

    public function test_un_miembro_recibe_403(): void
    {
        $tarea = Tarea::factory()->create();

        $this->actingAs(Usuario::factory()->create())
            ->postJson("/api/admin/tareas/{$tarea->id}/publicar")
            ->assertForbidden();

        $this->assertSame('borrador', $tarea->fresh()->estado->value);
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->postJson('/api/admin/tareas/'.Tarea::factory()->create()->id.'/publicar')->assertUnauthorized();
    }

    private function publicar(Tarea $tarea): TestResponse
    {
        return $this->actingAs($this->administrador)->postJson("/api/admin/tareas/{$tarea->id}/publicar");
    }

    /**
     * Una tarea de dos horas, en borrador si no se indica otro estado. Los plazos vencen el día
     * anterior. $inicio, en hora de Madrid. La factory sola no sirve para publicar: calcula las
     * fechas con el reloj real, no con el de travelTo().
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
            'limite_cancelacion' => $inicio->copy()->subDay(),
            ...$datos,
        ]);
    }

    /**
     * La tarea tal como está en la base de datos.
     *
     * @return array<string, mixed>
     */
    private function fila(Tarea $tarea): array
    {
        return Arr::except((array) Tarea::query()->toBase()->find($tarea->id), 'updated_at');
    }
}
