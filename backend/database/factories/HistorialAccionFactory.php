<?php

namespace Database\Factories;

use App\Models\HistorialAccion;
use App\Models\Tarea;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<HistorialAccion> */
class HistorialAccionFactory extends Factory
{
    protected $model = HistorialAccion::class;

    public function definition(): array
    {
        return [
            'admin_id' => Usuario::factory()->administrador(),
            'tarea_id' => null,
            'tarea_destino_id' => null,
            'tipo_accion' => 'baja_miembro',
            'motivo' => fake()->sentence(),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (HistorialAccion $accion) {
            $accion->usuariosAfectados()->attach(Usuario::factory()->create()->id);
        });
    }

    public function sobreTarea(Tarea $tarea, string $tipo = 'anadir'): static
    {
        return $this->state(fn () => [
            'tarea_id' => $tarea->id,
            'tipo_accion' => $tipo,
        ]);
    }

    public function mover(Tarea $origen, Tarea $destino): static
    {
        return $this->state(fn () => [
            'tarea_id' => $origen->id,
            'tarea_destino_id' => $destino->id,
            'tipo_accion' => 'mover',
        ]);
    }
}
