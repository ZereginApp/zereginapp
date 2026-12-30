<?php

namespace App\Http\Resources;

use App\Enums\EstadoInscripcion;
use App\Models\Inscripcion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Esquema InscripcionPropia del contrato: una inscripción vista por su titular. Debe llegar
 * cargada con Inscripcion::propiasDe().
 *
 * @mixin Inscripcion
 */
class InscripcionPropiaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tarea' => new TareaResumenResource($this->tarea),
            'estado' => $this->estado,
            /* Fuera de la lista de espera */
            'posicion_espera' => $this->estado === EstadoInscripcion::EnEspera ? $this->posicion_espera : null,
            'limite_cancelacion' => $this->tarea->limite_cancelacion,
            'puede_cancelar' => $this->puedeCancelarse(),
            'cancelada_at' => $this->cancelada_at,
            /* El responsable de tarea es una mejora: en el MVP siempre es false. */
            'es_responsable' => false,
        ];
    }
}
