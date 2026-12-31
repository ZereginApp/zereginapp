<?php

namespace App\Http\Resources;

use App\Models\Tarea;
use Illuminate\Http\Request;

/**
 * Un elemento de GET /api/admin/tareas (listarTareasAdmin): TareaResumen con mi_inscripcion
 * siempre null. El campo no se añade en TareaResumenResource porque TareaDetalleResource lo
 * heredaría, y el detalle no lo devuelve hasta que existan las inscripciones.
 *
 * Cuando mi_inscripcion se calcule en TareaResumenResource, esta clase tendrá que seguir
 * forzando el null, o desaparecer si el contrato deja de pedirlo.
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
