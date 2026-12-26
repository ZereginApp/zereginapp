<?php

namespace App\Http\Resources;

use App\Models\Tarea;
use Illuminate\Http\Request;

/**
 * Un elemento de GET /api/admin/tareas (listarTareasAdmin): TareaResumen con mi_inscripcion
 * siempre null, como define el contrato para esta operación. Hay que ponerlo aquí porque el
 * listado no carga la inscripción del administrador, y sin ella TareaResumenResource omite el
 * campo.
 *
 * @mixin Tarea
 */
class TareaListadoAdminResource extends TareaResumenResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), ['mi_inscripcion' => null]);
    }
}
