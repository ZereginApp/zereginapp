<?php

namespace App\Http\Resources;

use App\Models\Tarea;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Esquema Cobertura del contrato: una tarea del panel y lo que le falta para llegar al mínimo. La
 * tarea debe llevar la ocupación (Tarea::conOcupacion()).
 *
 * No incluye sin_responsable: el responsable de tarea es una mejora, y en el MVP ninguna lo tiene.
 *
 * @mixin Tarea
 */
class CoberturaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'tarea' => new TareaListadoAdminResource($this->resource),
            'plazas_faltantes' => $this->plazasFaltantes(),
            'cubierta' => $this->estaCubierta(),
        ];
    }
}
