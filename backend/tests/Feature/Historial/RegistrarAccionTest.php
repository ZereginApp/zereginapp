<?php

namespace Tests\Feature\Historial;

use App\Enums\TipoAccion;
use App\Models\HistorialAccion;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Services\Historial;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use TypeError;
use ValueError;

/**
 * Servicio Historial: entradas con sus afectados, tipos y motivos no válidos y transacción.
 */
class RegistrarAccionTest extends TestCase
{
    use RefreshDatabase;

    private Historial $historial;

    private Usuario $administrador;

    protected function setUp(): void
    {
        parent::setUp();

        $this->historial = app(Historial::class);
        $this->administrador = Usuario::factory()->administrador()->create();
    }

    public function test_registra_una_accion_con_un_afectado(): void
    {
        $tarea = Tarea::factory()->create();
        $miembro = Usuario::factory()->create();

        $accion = $this->historial->registrar($this->administrador, TipoAccion::Anadir, 'Lo pidió en la asamblea.', [$miembro], $tarea);

        $this->assertSame(TipoAccion::Anadir, $accion->tipo_accion);
        $this->assertDatabaseHas('historial_acciones', [
            'id' => $accion->id,
            'admin_id' => $this->administrador->id,
            'tarea_id' => $tarea->id,
            'tarea_destino_id' => null,
            'tipo_accion' => 'anadir',
            'motivo' => 'Lo pidió en la asamblea.',
        ]);
        $this->assertDatabaseHas('historial_accion_usuario', ['historial_accion_id' => $accion->id, 'usuario_id' => $miembro->id]);
        $this->assertDatabaseCount('historial_accion_usuario', 1);
    }

    public function test_registra_varios_afectados_y_los_repetidos_una_sola_vez(): void
    {
        [$primero, $segundo] = Usuario::factory()->count(2)->create();

        $accion = $this->historial->registrar($this->administrador, TipoAccion::CancelarTarea, 'Se suspende por la lluvia.', [$primero, $segundo, $primero], Tarea::factory()->create());

        $this->assertEqualsCanonicalizing([$primero->id, $segundo->id], $accion->usuariosAfectados()->pluck('usuarios.id')->all());
        $this->assertDatabaseCount('historial_accion_usuario', 2);
    }

    /** Por ejemplo, al cancelar una tarea que no tenía inscripciones. */
    public function test_registra_una_accion_sin_afectados(): void
    {
        $this->historial->registrar($this->administrador, TipoAccion::CancelarTarea, 'Se suspende por la lluvia.', [], Tarea::factory()->create());

        $this->assertDatabaseCount('historial_acciones', 1);
        $this->assertDatabaseCount('historial_accion_usuario', 0);
    }

    public function test_registra_un_movimiento_con_la_tarea_de_origen_y_la_de_destino(): void
    {
        [$origen, $destino] = Tarea::factory()->count(2)->create();

        $accion = $this->historial->registrar($this->administrador, TipoAccion::Mover, 'Faltaba gente en el montaje.', [Usuario::factory()->create()], $origen, $destino);

        $this->assertDatabaseHas('historial_acciones', [
            'id' => $accion->id,
            'tarea_id' => $origen->id,
            'tarea_destino_id' => $destino->id,
            'tipo_accion' => 'mover',
        ]);
    }

    #[DataProvider('motivosVacios')]
    public function test_rechaza_un_motivo_vacio(string $motivo): void
    {
        $this->assertThrows(
            fn () => $this->historial->registrar($this->administrador, TipoAccion::BajaMiembro, $motivo, [Usuario::factory()->create()]),
            InvalidArgumentException::class,
        );
        $this->assertDatabaseCount('historial_acciones', 0);
    }

    public static function motivosVacios(): array
    {
        return [
            'vacío' => [''],
            'solo espacios' => ['   '],
        ];
    }

    /** El parámetro es del enum TipoAccion: un texto no se acepta, aunque sea un valor válido. */
    public function test_rechaza_un_tipo_que_no_es_uno_de_los_cinco(): void
    {
        $this->assertThrows(
            fn () => $this->historial->registrar($this->administrador, 'otro', 'Motivo.'),
            TypeError::class,
        );
        $this->assertDatabaseCount('historial_acciones', 0);
    }

    /** El cast del modelo también lo rechaza, para lo que se cree sin pasar por el servicio. */
    public function test_el_modelo_rechaza_un_tipo_que_no_es_uno_de_los_cinco(): void
    {
        $this->assertThrows(
            fn () => HistorialAccion::factory()->create(['tipo_accion' => 'otro']),
            ValueError::class,
        );
        $this->assertDatabaseCount('historial_acciones', 0);
    }

    public function test_si_falla_un_afectado_no_queda_ninguna_entrada(): void
    {
        /* Un usuario que no está en la base de datos: su fila en la tabla intermedia incumple la
        clave ajena después de haber creado la entrada. */
        $inexistente = (new Usuario)->forceFill(['id' => 9999]);

        $this->assertThrows(
            fn () => $this->historial->registrar($this->administrador, TipoAccion::BajaMiembro, 'Baja comunicada.', [Usuario::factory()->create(), $inexistente]),
            QueryException::class,
        );
        $this->assertDatabaseCount('historial_acciones', 0);
        $this->assertDatabaseCount('historial_accion_usuario', 0);
    }
}
