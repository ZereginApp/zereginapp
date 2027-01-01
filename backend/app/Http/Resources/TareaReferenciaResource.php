<?php

namespace App\Http\Resources;

use App\Models\Tarea;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Esquema TareaReferencia del contrato: una tarea citada en el historial, que puede estar
 * eliminada.
 *
 * @mixin Tarea
 */
class TareaReferenciaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'titulo' => $this->titulo,
            'inicio' => $this->inicio,
            /* Las eliminadas no tienen detalle que abrir: GET /api/admin/tareas/{tarea} da 404. */
            'eliminada' => $this->trashed(),
        ];
    }
}
