<?php

namespace App\Http\Resources;

use App\Models\Tarea;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Esquema Ocupacion del contrato: solo lo que cambia con las inscripciones, para refrescar el
 * catálogo sin recargarlo. La tarea debe llevar la ocupación (Tarea::conOcupacion()).
 *
 * @mixin Tarea
 */
class OcupacionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'plazas_ocupadas' => $this->plazas_ocupadas,
            'plazas_disponibles' => $this->plazasDisponibles(),
            'en_espera' => $this->en_espera,
        ];
    }
}
