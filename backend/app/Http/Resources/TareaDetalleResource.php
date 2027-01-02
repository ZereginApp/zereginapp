<?php

namespace App\Http\Resources;

use App\Models\Tarea;
use App\Support\Regla;
use Illuminate\Http\Request;

/**
 * Esquema TareaDetalle del contrato: TareaResumen más los datos de la ficha de la tarea.
 * Extiende TareaResumenResource igual que el contrato hace allOf de TareaResumen.
 *
 * mi_inscripcion, puede_inscribirse y motivos son del usuario de la sesión, también si es un
 * administrador. La tarea debe llegar cargada con Tarea::cargarDetallePara().
 *
 * @mixin Tarea
 */
class TareaDetalleResource extends TareaResumenResource
{
    /**
     * @param  list<Regla>  $incumplidas  Lo que devuelve ReglasInscripcion::incumplidas() para el
     *                                    usuario de la sesión. Es obligatorio para que ninguna
     *                                    operación pueda olvidarlo.
     */
    public function __construct(Tarea $tarea, private readonly array $incumplidas)
    {
        parent::__construct($tarea);
    }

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
            /* También es true si solo queda sitio en la lista de espera. */
            'puede_inscribirse' => $this->incumplidas === [],
            /* Solo los códigos: el frontend tiene su texto para cada uno. */
            'motivos' => array_column($this->incumplidas, 'codigo'),
            /* El responsable de tarea es una mejora: en el MVP siempre es null. */
            'responsable' => null,
        ]);
    }
}
