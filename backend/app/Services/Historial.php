<?php

namespace App\Services;

use App\Enums\TipoAccion;
use App\Models\HistorialAccion;
use App\Models\Tarea;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Registro de las acciones de los administradores sobre las inscripciones y de las bajas y
 * reactivaciones de miembros: una entrada por acción, con los miembros afectados en
 * historial_accion_usuario.
 */
class Historial
{
    /**
     * Registra una acción y sus afectados en la misma transacción: si falla alguno, no queda
     * ninguna entrada a medias. Si quien llama ya tiene una transacción abierta, esta pasa a ser
     * un punto de guardado dentro de ella, así que la acción y su entrada se confirman juntas.
     *
     * @param  iterable<Usuario>  $afectados  Ninguno, uno o varios; los repetidos cuentan una vez.
     * @param  Tarea|null  $tarea  Tarea sobre la que se actúa; en mover, la de origen.
     * @param  Tarea|null  $tareaDestino  Solo en mover.
     *
     * @throws InvalidArgumentException Si el motivo está vacío.
     */
    public function registrar(
        Usuario $administrador,
        TipoAccion $tipo,
        string $motivo,
        iterable $afectados = [],
        ?Tarea $tarea = null,
        ?Tarea $tareaDestino = null,
    ): HistorialAccion {
        /* Los FormRequest validan el motivo antes de llegar aquí: si llega vacío es un fallo de
        programación, y se para antes de dejar una entrada sin motivo. */
        if (trim($motivo) === '') {
            throw new InvalidArgumentException('El motivo de una acción del historial es obligatorio.');
        }

        /* La clave primaria de historial_accion_usuario es el par, así que no puede haber repetidos. */
        $idsAfectados = collect($afectados)
            ->map(fn (Usuario $usuario) => $usuario->getKey())
            ->unique()
            ->values();

        return DB::transaction(function () use ($administrador, $tipo, $motivo, $idsAfectados, $tarea, $tareaDestino) {
            $accion = HistorialAccion::create([
                'admin_id' => $administrador->getKey(),
                'tarea_id' => $tarea?->getKey(),
                'tarea_destino_id' => $tareaDestino?->getKey(),
                'tipo_accion' => $tipo,
                'motivo' => $motivo,
            ]);

            $accion->usuariosAfectados()->attach($idsAfectados);

            return $accion;
        });
    }
}
