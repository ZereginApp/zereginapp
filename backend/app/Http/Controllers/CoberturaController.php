<?php

namespace App\Http\Controllers;

use App\Enums\EstadoTarea;
use App\Http\Requests\ObtenerCoberturaRequest;
use App\Http\Resources\CoberturaResource;
use App\Models\Tarea;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Panel de cobertura del administrador (CU12). La ruta va en el grupo admin.
 */
class CoberturaController extends Controller
{
    /**
     * GET /api/admin/cobertura (obtenerCobertura). Las tareas publicadas que aún no han terminado,
     * también las que están en curso, sin paginar. Primero las que no llegan al mínimo de
     * confirmados y después las cubiertas, cada grupo por inicio.
     */
    public function obtener(ObtenerCoberturaRequest $request): AnonymousResourceCollection
    {
        $dia = $request->validated('dia');
        $tipoTareaId = $request->validated('tipo_tarea_id');

        [$cubiertas, $sinCubrir] = Tarea::query()
            ->where('estado', EstadoTarea::Publicada)
            ->where('fin', '>', now())
            ->with(Tarea::relacionesDeResumen())
            ->conOcupacion()
            ->when($dia !== null, fn (Builder $consulta) => $consulta->queEmpiezanEl($dia))
            ->when($tipoTareaId !== null, fn (Builder $consulta) => $consulta->where('tipo_tarea_id', $tipoTareaId))
            ->orderBy('inicio')
            /* Desempata las que empiezan a la vez, para que el orden no cambie entre peticiones. */
            ->orderBy('id')
            ->get()
            /* Cada grupo conserva el orden de la consulta. */
            ->partition(fn (Tarea $tarea) => $tarea->estaCubierta());

        return CoberturaResource::collection($sinCubrir->concat($cubiertas));
    }
}
