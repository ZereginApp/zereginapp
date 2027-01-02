<?php

namespace Tests\Feature\Tareas;

use App\Enums\TipoAccion;
use App\Models\HistorialAccion;
use App\Models\Inscripcion;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Services\Historial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/**
 * POST /api/admin/tareas/{tarea}/cancelar (cancelarTarea): estados, inscripciones, historial,
 * transacción, motivo y acceso.
 */
class CancelarTareaTest extends TestCase
{
    use RefreshDatabase;

    private const MOTIVO = 'Se suspende por la lluvia.';

    private Usuario $administrador;

    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');

        $this->travelTo(Carbon::parse('2027-08-05 10:00:00'));

        $this->administrador = Usuario::factory()->administrador()->create();
    }

    /** La respuesta es el detalle completo, el mismo que devuelve después obtenerTareaAdmin. */
    #[DataProvider('estadosCancelables')]
    public function test_cancela_la_tarea_y_devuelve_el_detalle(string $estado): void
    {
        $tarea = $this->tarea('2027-08-06 18:00:00', $estado);
        Inscripcion::factory()->create(['tarea_id' => $tarea->id]);
        Inscripcion::factory()->enEspera()->create(['tarea_id' => $tarea->id]);

        $cancelada = $this->cancelar($tarea)
            ->assertOk()
            ->assertJsonPath('data.id', $tarea->id)
            ->assertJsonPath('data.estado', 'cancelada')
            ->assertJsonPath('data.plazas_ocupadas', 0)
            ->assertJsonPath('data.en_espera', 0)
            ->json();

        $this->getJson("/api/admin/tareas/{$tarea->id}")->assertOk()->assertExactJson($cancelada);
    }

    /** @return array<string, array{string}> */
    public static function estadosCancelables(): array
    {
        return ['publicada' => ['publicada'], 'borrador' => ['borrador']];
    }

    #[DataProvider('iniciosPasados')]
    public function test_cancela_una_tarea_que_ya_ha_empezado_o_terminado(string $inicio): void
    {
        $tarea = $this->tarea($inicio);
        $inscripcion = Inscripcion::factory()->create(['tarea_id' => $tarea->id]);

        $this->cancelar($tarea)->assertOk()->assertJsonPath('data.estado', 'cancelada');

        $this->assertSame('cancelada', $inscripcion->fresh()->estado->value);
    }

    /** @return array<string, array{string}> */
    public static function iniciosPasados(): array
    {
        return ['en curso' => ['2027-08-05 09:00:00'], 'terminada' => ['2027-08-04 18:00:00']];
    }

    /** en_espera_desde se vacía: la restricción CHECK de MySQL lo exige en una cancelada. */
    public function test_cancela_las_inscripciones_confirmadas_y_en_espera(): void
    {
        $tarea = $this->tarea();
        $confirmada = Inscripcion::factory()->create(['tarea_id' => $tarea->id]);
        $enEspera = Inscripcion::factory()->enEspera()->create(['tarea_id' => $tarea->id]);

        $this->cancelar($tarea)->assertOk();

        foreach ([$confirmada, $enEspera] as $inscripcion) {
            $this->assertDatabaseHas('inscripciones', [
                'id' => $inscripcion->id,
                'estado' => 'cancelada',
                'cancelada_at' => '2027-08-05 10:00:00',
                'en_espera_desde' => null,
            ]);
        }
    }

    /** Quien ya había cancelado conserva su fecha y no figura entre los afectados. */
    public function test_no_toca_las_ya_canceladas_ni_las_de_otras_tareas(): void
    {
        $tarea = $this->tarea();
        $yaCancelada = Inscripcion::factory()->create([
            'tarea_id' => $tarea->id,
            'estado' => 'cancelada',
            'cancelada_at' => '2027-08-01 12:00:00',
        ]);
        $deOtraTarea = Inscripcion::factory()->create(['tarea_id' => $this->tarea()->id]);

        $this->cancelar($tarea)->assertOk();

        $this->assertDatabaseHas('inscripciones', ['id' => $yaCancelada->id, 'cancelada_at' => '2027-08-01 12:00:00']);
        $this->assertDatabaseHas('inscripciones', ['id' => $deOtraTarea->id, 'estado' => 'confirmada']);
        $this->assertDatabaseCount('historial_accion_usuario', 0);
    }

    public function test_registra_una_sola_entrada_con_todos_los_afectados(): void
    {
        $tarea = $this->tarea();
        $confirmadas = Inscripcion::factory()->count(2)->create(['tarea_id' => $tarea->id]);
        $enEspera = Inscripcion::factory()->enEspera()->create(['tarea_id' => $tarea->id]);

        $this->cancelar($tarea)->assertOk();

        $entrada = HistorialAccion::sole();
        $this->assertSame(TipoAccion::CancelarTarea, $entrada->tipo_accion);
        $this->assertSame($this->administrador->id, $entrada->admin_id);
        $this->assertSame($tarea->id, $entrada->tarea_id);
        $this->assertNull($entrada->tarea_destino_id);
        $this->assertSame(self::MOTIVO, $entrada->motivo);
        $this->assertEqualsCanonicalizing(
            [...$confirmadas->pluck('usuario_id'), $enEspera->usuario_id],
            $entrada->usuariosAfectados->pluck('id')->all(),
        );
    }

    public function test_sin_inscritos_la_entrada_queda_sin_afectados(): void
    {
        $this->cancelar($this->tarea())->assertOk();

        $this->assertCount(0, HistorialAccion::sole()->usuariosAfectados);
    }

    /** El historial es el último paso: al fallar, ya han cambiado la tarea y la inscripción. */
    public function test_si_algo_falla_no_cambia_nada(): void
    {
        $tarea = $this->tarea();
        $inscripcion = Inscripcion::factory()->create(['tarea_id' => $tarea->id]);
        $this->mock(Historial::class, fn (MockInterface $historial) => $historial
            ->shouldReceive('registrar')
            ->once()
            ->andThrow(new RuntimeException('Fallo simulado del historial.')));

        $this->cancelar($tarea)->assertInternalServerError();

        $this->assertSame('publicada', $tarea->fresh()->estado->value);
        $this->assertDatabaseHas('inscripciones', ['id' => $inscripcion->id, 'estado' => 'confirmada', 'cancelada_at' => null]);
    }

    #[DataProvider('operacionesNoPermitidas')]
    public function test_la_cancelacion_es_definitiva(string $metodo, string $ruta, string $mensaje): void
    {
        $tarea = $this->tarea();
        $this->cancelar($tarea)->assertOk();

        $this->json($metodo, "/api/admin/tareas/{$tarea->id}{$ruta}", ['motivo' => 'Otro motivo.'])
            ->assertUnprocessable()
            ->assertExactJson(['message' => $mensaje, 'codigo' => 'tarea_cancelada']);

        $this->assertSame('cancelada', $tarea->fresh()->estado->value);
        $this->assertSame(self::MOTIVO, HistorialAccion::sole()->motivo);
    }

    /** @return array<string, array{string, string, string}> */
    public static function operacionesNoPermitidas(): array
    {
        return [
            'cancelar otra vez' => ['POST', '/cancelar', 'La tarea ya está cancelada.'],
            'publicar' => ['POST', '/publicar', 'Una tarea cancelada no se puede volver a publicar.'],
            'modificar' => ['PATCH', '', 'Una tarea cancelada no se puede modificar.'],
        ];
    }

    public function test_un_borrador_con_participantes_se_puede_eliminar_tras_cancelarlo(): void
    {
        $tarea = $this->tarea(estado: 'borrador');
        Inscripcion::factory()->create(['tarea_id' => $tarea->id]);

        $this->cancelar($tarea)->assertOk();
        $this->deleteJson("/api/admin/tareas/{$tarea->id}")->assertNoContent();

        $this->assertSoftDeleted($tarea);
    }

    #[DataProvider('motivosNoValidos')]
    public function test_el_motivo_es_obligatorio(mixed $motivo): void
    {
        $tarea = $this->tarea();

        $this->cancelar($tarea, $motivo === 'ausente' ? [] : ['motivo' => $motivo])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['motivo']);

        $this->assertSame('publicada', $tarea->fresh()->estado->value);
    }

    /** @return array<string, array{mixed}> */
    public static function motivosNoValidos(): array
    {
        return [
            'ausente' => ['ausente'],
            'vacío' => [''],
            'solo espacios' => ['   '],
            'de 1001 caracteres' => [Str::repeat('a', 1001)],
            'no es texto' => [['Lluvia.']],
        ];
    }

    public function test_acepta_un_motivo_de_1000_caracteres(): void
    {
        $this->cancelar($this->tarea(), ['motivo' => Str::repeat('a', 1000)])->assertOk();
    }

    public function test_un_id_que_no_existe_responde_404(): void
    {
        $this->actingAs($this->administrador)
            ->postJson('/api/admin/tareas/9999/cancelar', ['motivo' => self::MOTIVO])
            ->assertNotFound();
    }

    public function test_un_miembro_recibe_403(): void
    {
        $tarea = $this->tarea();

        $this->actingAs(Usuario::factory()->create())
            ->postJson("/api/admin/tareas/{$tarea->id}/cancelar", ['motivo' => self::MOTIVO])
            ->assertForbidden();

        $this->assertSame('publicada', $tarea->fresh()->estado->value);
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->postJson("/api/admin/tareas/{$this->tarea()->id}/cancelar", ['motivo' => self::MOTIVO])
            ->assertUnauthorized();
    }

    /** @param  array<string, mixed>  $datos */
    private function cancelar(Tarea $tarea, array $datos = ['motivo' => self::MOTIVO]): TestResponse
    {
        return $this->actingAs($this->administrador)->postJson("/api/admin/tareas/{$tarea->id}/cancelar", $datos);
    }

    /** Tarea de dos horas, con los límites antes del inicio, como exige MySQL. */
    private function tarea(string $inicio = '2027-08-06 18:00:00', string $estado = 'publicada'): Tarea
    {
        $inicio = Carbon::parse($inicio);

        return Tarea::factory()->create([
            'estado' => $estado,
            'inicio' => $inicio,
            'fin' => $inicio->copy()->addHours(2),
            'limite_inscripcion' => $inicio->copy()->subDay(),
            'limite_cancelacion' => $inicio->copy()->subHours(2),
        ]);
    }
}
