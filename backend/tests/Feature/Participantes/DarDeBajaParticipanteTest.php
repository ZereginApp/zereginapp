<?php

namespace Tests\Feature\Participantes;

use App\Models\HistorialAccion;
use App\Models\Inscripcion;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Services\Historial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/**
 * POST /api/admin/tareas/{tarea}/participantes/{usuario}/baja (darDeBajaParticipante): cancelación,
 * promoción de la lista de espera, historial, validación y acceso.
 */
class DarDeBajaParticipanteTest extends TestCase
{
    use RefreshDatabase;

    private const string MOTIVO = 'No puede venir.';

    private Usuario $administrador;

    private Usuario $miembro;

    private Tarea $tarea;

    /** Con una sola plaza: el miembro, confirmado, la llena. El plazo de cancelación ya ha vencido. */
    protected function setUp(): void
    {
        parent::setUp();

        /* Sin un Origin de SANCTUM_STATEFUL_DOMAINS, Sanctum no abre la sesión. */
        $this->withHeader('Origin', 'http://localhost:4200');

        $this->travelTo(Carbon::parse('2027-08-05 09:00:00'));
        $this->administrador = Usuario::factory()->administrador()->create();
        $this->miembro = Usuario::factory()->create(['nombre' => 'Ane', 'apellidos' => 'Ruiz', 'anio_ingreso' => 2020]);
        $this->tarea = Tarea::factory()->create([
            'estado' => 'publicada',
            'inicio' => Carbon::parse('2027-08-05 10:00:00'),
            'fin' => Carbon::parse('2027-08-05 12:00:00'),
            'limite_inscripcion' => Carbon::parse('2027-08-04 10:00:00'),
            'limite_cancelacion' => Carbon::parse('2027-08-04 10:00:00'),
            'plazas_minimas' => 1,
            'plazas_maximas' => 1,
        ]);
    }

    public function test_cancela_la_inscripcion_y_devuelve_el_esquema_participante(): void
    {
        $inscripcion = $this->inscribir();

        $this->darDeBaja()->assertOk()->assertExactJson(['data' => [
            'inscripcion_id' => $inscripcion->id,
            'usuario' => [
                'id' => $this->miembro->id,
                'nombre' => 'Ane',
                'apellidos' => 'Ruiz',
                'categoria' => ['id' => $this->miembro->categoria_id, 'nombre' => $this->miembro->categoria->nombre],
                'antiguedad' => 7,
            ],
            'estado' => 'cancelada',
            'origen' => 'usuario',
            'posicion_espera' => null,
            'created_at' => '2027-08-05T09:00:00+02:00',
        ]]);
        $this->assertDatabaseHas('inscripciones', ['id' => $inscripcion->id, 'estado' => 'cancelada', 'cancelada_at' => '2027-08-05 09:00:00']);
    }

    /** También con promoción: esa no es una acción del administrador. */
    public function test_registra_una_sola_entrada_en_el_historial(): void
    {
        $this->inscribir();
        $this->esperar();

        $this->darDeBaja()->assertOk();

        $entrada = HistorialAccion::query()->sole();
        $this->assertSame('baja', $entrada->tipo_accion->value);
        $this->assertSame(self::MOTIVO, $entrada->motivo);
        $this->assertSame($this->administrador->id, $entrada->admin_id);
        $this->assertSame($this->tarea->id, $entrada->tarea_id);
        $this->assertNull($entrada->tarea_destino_id);
        $this->assertSame([$this->miembro->id], $entrada->usuariosAfectados->modelKeys());
    }

    public function test_la_plaza_pasa_a_la_lista_de_espera(): void
    {
        $this->inscribir();
        $primera = $this->esperar();
        $segunda = $this->esperar();

        $this->darDeBaja()->assertOk();

        $this->assertEstado('confirmada', $primera);
        $this->assertEstado('en_espera', $segunda);
    }

    /** Estaba en espera: no libera ninguna plaza. */
    public function test_quitar_a_quien_esta_en_espera_no_promociona_a_nadie(): void
    {
        Inscripcion::factory()->for($this->tarea)->create();
        $propia = $this->inscribir('en_espera');
        $otra = $this->esperar();

        $this->darDeBaja()->assertOk()->assertJsonPath('data.posicion_espera', null);

        $this->assertDatabaseHas('inscripciones', ['id' => $propia->id, 'estado' => 'cancelada', 'en_espera_desde' => null]);
        $this->assertEstado('en_espera', $otra);
    }

    /** Por ejemplo, porque no se presentó. */
    public function test_con_la_tarea_empezada_lo_quita_sin_promocionar_a_nadie(): void
    {
        $inscripcion = $this->inscribir();
        $otra = $this->esperar();
        $this->travelTo(Carbon::parse('2027-08-05 10:30:00'));

        $this->darDeBaja()->assertOk();

        $this->assertEstado('cancelada', $inscripcion);
        $this->assertEstado('en_espera', $otra);
        $this->assertDatabaseCount('historial_acciones', 1);
    }

    /** La baja de un miembro conserva sus inscripciones en las tareas ya empezadas. */
    public function test_quita_a_un_miembro_dado_de_baja(): void
    {
        $inscripcion = $this->inscribir();
        $this->miembro->update(['fecha_baja' => now()]);

        $this->darDeBaja()->assertOk();

        $this->assertEstado('cancelada', $inscripcion);
    }

    public function test_un_administrador_puede_quitarse_a_si_mismo(): void
    {
        $this->miembro = $this->administrador;
        $inscripcion = $this->inscribir();

        $this->darDeBaja()->assertOk();

        $this->assertEstado('cancelada', $inscripcion);
        $this->assertSame([$this->administrador->id], HistorialAccion::query()->sole()->usuariosAfectados->modelKeys());
    }

    #[DataProvider('noParticipantes')]
    public function test_quien_no_es_participante_responde_422(bool $cancelada): void
    {
        /* Otro confirmado en la misma tarea no cuenta, ni el miembro en otra. */
        $otro = Inscripcion::factory()->for($this->tarea)->create();
        $enOtraTarea = Inscripcion::factory()->for($this->miembro)->create();
        if ($cancelada) {
            $this->inscribir('cancelada');
        }

        $this->darDeBaja()->assertUnprocessable()->assertExactJson([
            'message' => 'El miembro no está inscrito en la tarea.',
            'codigo' => 'no_es_participante',
        ]);

        $this->assertEstado('confirmada', $otro);
        $this->assertEstado('confirmada', $enOtraTarea);
        $this->assertDatabaseCount('historial_acciones', 0);
    }

    /** @return array<string, array{bool}> */
    public static function noParticipantes(): array
    {
        return ['nunca se inscribió' => [false], 'ya la canceló' => [true]];
    }

    public function test_repetir_la_baja_no_deja_otra_entrada_en_el_historial(): void
    {
        $this->inscribir();

        $this->darDeBaja()->assertOk();
        $this->darDeBaja()->assertUnprocessable()->assertJsonPath('codigo', 'no_es_participante');

        $this->assertDatabaseCount('historial_acciones', 1);
    }

    /** El historial falla cuando ya se ha cancelado la inscripción y promocionado a otra. */
    public function test_si_falla_el_historial_no_cambia_nada(): void
    {
        $inscripcion = $this->inscribir();
        $otra = $this->esperar();
        $this->mock(Historial::class, fn (MockInterface $historial) => $historial
            ->shouldReceive('registrar')
            ->once()
            ->andThrow(new RuntimeException('Fallo simulado del historial.')));

        $this->darDeBaja()->assertInternalServerError();

        $this->assertEstado('confirmada', $inscripcion);
        $this->assertEstado('en_espera', $otra);
    }

    public function test_sin_motivo_responde_422(): void
    {
        $inscripcion = $this->inscribir();

        $this->darDeBaja(['motivo' => '   '])->assertUnprocessable()->assertOnlyJsonValidationErrors('motivo');

        $this->assertEstado('confirmada', $inscripcion);
    }

    public function test_una_tarea_eliminada_o_un_miembro_que_no_existe_responden_404(): void
    {
        $this->actingAs($this->administrador);

        $this->postJson("/api/admin/tareas/{$this->tarea->id}/participantes/9999/baja", ['motivo' => self::MOTIVO])->assertNotFound();

        $this->tarea->delete();
        $this->darDeBaja()->assertNotFound();
    }

    public function test_un_miembro_recibe_403(): void
    {
        $inscripcion = $this->inscribir();

        $this->actingAs($this->miembro)->postJson($this->ruta(), ['motivo' => self::MOTIVO])->assertForbidden();

        $this->assertEstado('confirmada', $inscripcion);
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->postJson($this->ruta())->assertUnauthorized();
    }

    /** @param  array<string, mixed>  $datos */
    private function darDeBaja(array $datos = []): TestResponse
    {
        return $this->actingAs($this->administrador)->postJson($this->ruta(), ['motivo' => self::MOTIVO, ...$datos]);
    }

    private function ruta(): string
    {
        return "/api/admin/tareas/{$this->tarea->id}/participantes/{$this->miembro->id}/baja";
    }

    private function inscribir(string $estado = 'confirmada'): Inscripcion
    {
        $inscripcion = Inscripcion::factory()->para($this->tarea, $this->miembro);

        return match ($estado) {
            'confirmada' => $inscripcion->create(),
            'en_espera' => $inscripcion->enEspera()->create(),
            'cancelada' => $inscripcion->cancelada()->create(),
        };
    }

    /** Otro miembro, en la lista de espera. */
    private function esperar(): Inscripcion
    {
        return Inscripcion::factory()->for($this->tarea)->enEspera()->create();
    }

    private function assertEstado(string $estado, Inscripcion $inscripcion): void
    {
        $this->assertSame($estado, $inscripcion->fresh()->estado->value);
    }
}
