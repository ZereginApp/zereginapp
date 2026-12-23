<?php

namespace Tests\Feature\Historial;

use App\Models\HistorialAccion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

/**
 * Las entradas del historial no se pueden modificar ni borrar desde el modelo (RF09.2).
 */
class HistorialInmutableTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_se_puede_modificar_una_entrada(): void
    {
        $accion = HistorialAccion::factory()->create(['motivo' => 'Baja comunicada.']);

        $this->assertThrows(
            fn () => $accion->update(['motivo' => 'Otro motivo.']),
            LogicException::class,
            'Las entradas del historial no se pueden modificar.',
        );
        $this->assertDatabaseHas('historial_acciones', ['id' => $accion->id, 'motivo' => 'Baja comunicada.']);
    }

    public function test_no_se_puede_borrar_una_entrada(): void
    {
        $accion = HistorialAccion::factory()->create();

        $this->assertThrows(
            fn () => $accion->delete(),
            LogicException::class,
            'Las entradas del historial no se pueden borrar.',
        );
        $this->assertModelExists($accion);
    }
}
