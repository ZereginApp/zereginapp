<?php

namespace App\Http\Resources;

use App\Models\HistorialAccion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Esquema HistorialAccion del contrato. Los nombres y los títulos son los actuales, no los del
 * momento de la acción: el historial solo guarda identificadores.
 *
 * Conviene cargar antes las cuatro relaciones. Si falta alguna, se consulta aquí, pero en un listado
 * serían varias consultas por entrada.
 *
 * @mixin HistorialAccion
 */
class HistorialAccionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tipo_accion' => $this->tipo_accion,
            'administrador' => new UsuarioResumenResource($this->administrador),
            'usuarios_afectados' => UsuarioResumenResource::collection($this->usuariosAfectados),
            /* Null en las bajas y reactivaciones de miembros. */
            'tarea' => $this->tareaOrigen === null ? null : new TareaReferenciaResource($this->tareaOrigen),
            /* Solo en mover. */
            'tarea_destino' => $this->tareaDestino === null ? null : new TareaReferenciaResource($this->tareaDestino),
            'motivo' => $this->motivo,
            'created_at' => $this->created_at,
        ];
    }
}
