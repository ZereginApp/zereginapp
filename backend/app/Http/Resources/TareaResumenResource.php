<?php

namespace App\Http\Resources;

use App\Models\Tarea;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Esquema TareaResumen del contrato: un elemento del catálogo de tareas.
 *
 * Conviene cargar antes tipoTarea, categoriasPermitidas y la ocupación (cargarOcupacion() o el
 * scope conOcupacion()). Si falta algo, se consulta aquí, para que ningún campo desaparezca de
 * la respuesta, pero en un listado serían varias consultas por tarea.
 *
 * mi_inscripcion no se devuelve todavía: llegará con las inscripciones. La excepción es
 * TareaListadoAdminResource, que la devuelve siempre null: habrá que revisarla entonces.
 *
 * @mixin Tarea
 */
class TareaResumenResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        if (! array_key_exists('plazas_ocupadas', $this->resource->getAttributes())) {
            $this->resource->cargarOcupacion();
        }

        return [
            'id' => $this->id,
            'titulo' => $this->titulo,
            'tipo_tarea' => new TipoTareaResource($this->tipoTarea),
            'estado' => $this->estado,
            'inicio' => $this->inicio,
            'fin' => $this->fin,
            'plazas_minimas' => $this->plazas_minimas,
            'plazas_maximas' => $this->plazas_maximas,
            'plazas_ocupadas' => $this->plazas_ocupadas,
            /* Las reglas nunca dejan más confirmados que plazas; max() es una salvaguarda, porque el
            contrato promete que nunca es negativo. */
            'plazas_disponibles' => max(0, $this->plazas_maximas - $this->plazas_ocupadas),
            'admite_lista_espera' => $this->admite_lista_espera,
            'antiguedad_minima' => $this->antiguedad_minima,
            /* Vacía significa abierta a todas las categorías. */
            'categorias_permitidas' => CategoriaResource::collection($this->categoriasPermitidas),
        ];
    }
}
