<?php

namespace App\Http\Resources;

use App\Enums\EstadoInscripcion;
use App\Models\Inscripcion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Esquema EstadoMiInscripcion del contrato: la inscripción del usuario de la sesión dentro de una
 * tarea. La consulta debe incluir la posición (Inscripcion::conPosicionEspera()).
 *
 * @mixin Inscripcion
 */
class EstadoMiInscripcionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'estado' => $this->estado,
            /* Fuera de la lista de espera, la subconsulta da 0, pero el contrato pide null. */
            'posicion_espera' => $this->estado === EstadoInscripcion::EnEspera ? $this->posicion_espera : null,
        ];
    }
}
