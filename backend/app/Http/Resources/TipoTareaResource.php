<?php

namespace App\Http\Resources;

use App\Models\TipoTarea;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Esquema TipoTarea del contrato. Lo usa GET /api/tipos-tarea.
 *
 * Los campos se enumeran uno a uno (lista blanca): una columna nueva de la tabla
 * tipos_tarea no aparece en la API hasta que se añade aquí.
 *
 * @mixin TipoTarea
 */
class TipoTareaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
        ];
    }
}
