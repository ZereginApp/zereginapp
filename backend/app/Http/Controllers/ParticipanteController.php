<?php

namespace App\Http\Controllers;

use App\Enums\EstadoInscripcion;
use App\Http\Resources\ParticipanteResource;
use App\Models\Inscripcion;
use App\Models\Tarea;
use Illuminate\Http\JsonResponse;

/**
 * Gestión de los participantes de una tarea por parte del administrador (CU10). Todas las rutas van
 * en el grupo admin.
 */
class ParticipanteController extends Controller
{
    /**
     * GET /api/admin/tareas/{tarea}/participantes (listarParticipantes). Los confirmados, por fecha
     * de inscripción, y la lista de espera, por posición. En cualquier estado de la tarea; en una
     * cancelada las dos listas están vacías, porque cancelarla cancela todas sus inscripciones.
     */
    public function listar(Tarea $tarea): JsonResponse
    {
        [$confirmados, $enEspera] = $tarea->inscripciones()
            ->comoParticipante()
            ->whereIn('estado', [EstadoInscripcion::Confirmada, EstadoInscripcion::EnEspera])
            ->orderBy('created_at')
            /* Desempata las del mismo segundo, para que el orden no cambie entre peticiones. */
            ->orderBy('id')
            ->get()
            ->partition(fn (Inscripcion $inscripcion) => $inscripcion->estado === EstadoInscripcion::Confirmada);

        return response()->json(['data' => [
            'confirmados' => ParticipanteResource::collection($confirmados->values()),
            'en_espera' => ParticipanteResource::collection($enEspera->sortBy('posicion_espera')->values()),
        ]]);
    }
}
