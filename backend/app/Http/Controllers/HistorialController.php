<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListarHistorialRequest;
use App\Http\Resources\HistorialAccionResource;
use App\Models\HistorialAccion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Consulta del historial de acciones. Es de solo lectura: las entradas las crea el servicio
 * Historial en cada acción, y no hay rutas para modificarlas ni borrarlas.
 */
class HistorialController extends Controller
{
    /**
     * GET /api/admin/historial (listarHistorial). Paginado, de la acción más reciente a la más
     * antigua.
     */
    public function listar(ListarHistorialRequest $request): AnonymousResourceCollection
    {
        $tareaId = $request->validated('tarea_id');
        $usuarioId = $request->validated('usuario_id');

        $acciones = HistorialAccion::query()
            ->with([
                'administrador',
                'tareaOrigen',
                'tareaDestino',
                /* El id desempata a quienes se llaman igual, por ejemplo dos anonimizados. */
                'usuariosAfectados' => fn ($afectados) => $afectados
                    ->orderBy('apellidos')
                    ->orderBy('nombre')
                    ->orderBy('usuarios.id'),
            ])
            /* Agrupado, para que el orWhere no anule el filtro del miembro. */
            ->when($tareaId !== null, fn (Builder $consulta) => $consulta->where(fn (Builder $tarea) => $tarea
                ->where('tarea_id', $tareaId)
                ->orWhere('tarea_destino_id', $tareaId)))
            /* A quién afecta la acción, no quién la hizo. */
            ->when($usuarioId !== null, fn (Builder $consulta) => $consulta
                ->whereHas('usuariosAfectados', fn (Builder $afectados) => $afectados->whereKey($usuarioId)))
            ->orderByDesc('created_at')
            /* La baja de un miembro deja varias entradas en el mismo segundo. */
            ->orderByDesc('id')
            ->paginate()
            /* Para que los enlaces de las páginas conserven los filtros. */
            ->withQueryString();

        return HistorialAccionResource::collection($acciones);
    }
}
