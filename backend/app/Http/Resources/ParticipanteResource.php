<?php

namespace App\Http\Resources;

use App\Enums\EstadoInscripcion;
use App\Models\Inscripcion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Esquema Participante del contrato: una inscripción vista por el administrador. Debe llegar
 * cargada con Inscripcion::comoParticipante().
 *
 * @mixin Inscripcion
 */
class ParticipanteResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'inscripcion_id' => $this->id,
            'usuario' => [
                'id' => $this->usuario->id,
                'nombre' => $this->usuario->nombre,
                'apellidos' => $this->usuario->apellidos,
                'categoria' => new CategoriaResource($this->usuario->categoria),
                /* En el año de la tarea, como en la regla de inscripción, para poder compararla con
                antiguedad_minima. Puede no coincidir con la del perfil, que usa el año actual. */
                'antiguedad' => $this->usuario->antiguedad($this->tarea->inicio->year),
            ],
            'estado' => $this->estado,
            'origen' => $this->origen,
            /* Fuera de la lista de espera, la subconsulta da 0, pero el contrato pide null. */
            'posicion_espera' => $this->estado === EstadoInscripcion::EnEspera ? $this->posicion_espera : null,
            'created_at' => $this->created_at,
        ];
    }
}
