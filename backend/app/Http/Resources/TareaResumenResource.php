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
 * mi_inscripcion solo se devuelve si se ha cargado con Tarea::conInscripcionDe() o
 * cargarInscripcionDe(). A diferencia de lo anterior, no se consulta aquí si falta: podría salir la
 * inscripción de otra persona.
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
            'plazas_disponibles' => $this->plazasDisponibles(),
            'admite_lista_espera' => $this->admite_lista_espera,
            'antiguedad_minima' => $this->antiguedad_minima,
            /* Vacía significa abierta a todas las categorías. */
            'categorias_permitidas' => CategoriaResource::collection($this->categoriasPermitidas),
            /* Null si nunca se ha inscrito. */
            'mi_inscripcion' => $this->whenLoaded('inscripcionPropia', fn ($inscripcion) => new EstadoMiInscripcionResource($inscripcion)),
        ];
    }
}
