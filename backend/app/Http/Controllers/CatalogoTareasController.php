<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListarTareasRequest;
use App\Http\Requests\ObtenerOcupacionRequest;
use App\Http\Resources\OcupacionResource;
use App\Http\Resources\TareaDetalleResource;
use App\Http\Resources\TareaResumenResource;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Services\ReglasInscripcion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Catálogo de tareas que ven los miembros. Un administrador ve aquí lo mismo que
 * cualquier miembro: los borradores están en TareaController.
 */
class CatalogoTareasController extends Controller
{
    /**
     * GET /api/tareas (listarTareas). Las tareas visibles para el usuario, por inicio y sin
     * paginar, también las que ya han terminado: el frontend las agrupa por día.
     */
    public function listar(ListarTareasRequest $request): AnonymousResourceCollection
    {
        /** @var Usuario $usuario */
        $usuario = $request->user();
        $dia = $request->validated('dia');
        $tipoTareaId = $request->validated('tipo_tarea_id');

        $tareas = Tarea::query()
            ->visiblesPara($usuario)
            ->with(Tarea::relacionesDeResumen())
            ->conOcupacion()
            ->conInscripcionDe($usuario)
            ->when($dia !== null, fn (Builder $consulta) => $consulta->queEmpiezanEl($dia))
            ->when($tipoTareaId !== null, fn (Builder $consulta) => $consulta->where('tipo_tarea_id', $tipoTareaId))
            /* con_plazas=false no filtra: no significa "solo las llenas". */
            ->when($request->boolean('con_plazas'), fn (Builder $consulta) => $consulta->publicadasConPlazas())
            ->orderBy('inicio')
            /* Desempata las que empiezan a la vez, para que el orden no cambie entre peticiones. */
            ->orderBy('id')
            ->get();

        return TareaResumenResource::collection($tareas);
    }

    /**
     * GET /api/tareas/{tarea} (obtenerTarea). El detalle, con lo que impide al usuario inscribirse
     * Una tarea que no puede ver responde el mismo 404 que un id que no existe, para no
     * revelar que hay un borrador. Por eso no usa route model binding, que la buscaría sin ese filtro.
     */
    public function mostrar(Request $request, string $tarea, ReglasInscripcion $reglas): TareaDetalleResource
    {
        /** @var Usuario $usuario */
        $usuario = $request->user();

        $visible = Tarea::query()->visiblesPara($usuario)->findOrFail($tarea);

        return new TareaDetalleResource($visible->cargarDetallePara($usuario), $reglas->incumplidas($visible, $usuario));
    }

    /**
     * GET /api/tareas/ocupacion?ids=1,2,3 (obtenerOcupacion). Una petición ligera para refrescar
     * el catálogo. Los ids que el usuario no puede ver se omiten, igual que los que no existen: así
     * la respuesta no revela que hay un borrador.
     */
    public function ocupacion(ObtenerOcupacionRequest $request): AnonymousResourceCollection
    {
        /** @var Usuario $usuario */
        $usuario = $request->user();

        $tareas = Tarea::query()
            ->select(['id', 'plazas_maximas'])
            ->visiblesPara($usuario)
            ->conOcupacion()
            ->whereKey($request->ids())
            ->orderBy('id')
            ->get();

        return OcupacionResource::collection($tareas);
    }
}
