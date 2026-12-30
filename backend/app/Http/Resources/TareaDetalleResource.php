<?php

namespace App\Http\Resources;

use App\Models\Tarea;
use Illuminate\Http\Request;

/**
 * Esquema TareaDetalle del contrato: TareaResumen más los datos de la ficha de la tarea.
 * Extiende TareaResumenResource igual que el contrato hace allOf de TareaResumen.
 *
 * puede_inscribirse y motivos no se devuelven todavía: los calculará el servicio de reglas de
 * inscripción (RF05).
 *
 * @mixin Tarea
 */
class TareaDetalleResource extends TareaResumenResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'descripcion' => $this->descripcion,
            'punto_encuentro' => $this->punto_encuentro,
            'instrucciones' => $this->instrucciones,
            'limite_inscripcion' => $this->limite_inscripcion,
            'limite_cancelacion' => $this->limite_cancelacion,
            /* El padre ya ha cargado la ocupación si faltaba. */
            'en_espera' => $this->en_espera,
            /* El responsable de tarea es una mejora: en el MVP siempre es null. */
            'responsable' => null,
        ]);
    }
}
