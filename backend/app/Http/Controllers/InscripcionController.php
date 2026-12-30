<?php

namespace App\Http\Controllers;

use App\Exceptions\ReglasIncumplidas;
use App\Http\Resources\InscripcionPropiaResource;
use App\Models\Inscripcion;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Services\Inscripciones;
use App\Services\ReglasInscripcion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * Las inscripciones del propio usuario (CU04, CU05). Un administrador se inscribe aquí con las
 * mismas reglas que cualquier miembro.
 */
class InscripcionController extends Controller
{
    /**
     * POST /api/tareas/{tarea}/inscripcion (inscribirseEnTarea). Confirmada o, si no quedan plazas,
     * en la lista de espera. Responde 201 también cuando reactiva una inscripción cancelada, y 422
     * con todos los motivos si incumple alguna regla.
     */
    public function inscribirse(Request $request, string $tarea, ReglasInscripcion $reglas, Inscripciones $inscripciones): JsonResponse
    {
        /** @var Usuario $usuario */
        $usuario = $request->user();

        /* El mismo 404 que en el detalle. Va antes de la transacción: en MySQL, la primera lectura
        sin bloqueo fija lo que verán las siguientes, y el recuento de plazas podría ser antiguo. */
        $visible = Tarea::query()->visiblesPara($usuario)->findOrFail($tarea);

        $inscripcion = DB::transaction(function () use ($visible, $usuario, $reglas, $inscripciones) {
            /* Primero la fila del miembro y después la de la tarea. La del miembro impide que se
            confirme a la vez en dos tareas que se solapan, o mientras le dan de baja; la de la
            tarea, que dos miembros ocupen la misma plaza. */
            $miembro = Usuario::query()->lockForUpdate()->findOrFail($usuario->getKey());
            $tarea = Tarea::query()->lockForUpdate()->findOrFail($visible->getKey());

            $incumplidas = $reglas->incumplidas($tarea, $miembro);

            if ($incumplidas !== []) {
                throw new ReglasIncumplidas($incumplidas, 'No puedes inscribirte en esta tarea.');
            }

            return $inscripciones->inscribir($tarea, $miembro);
        }, attempts: 3); /* Si MySQL la deshace por un interbloqueo, se repite. */

        return (new InscripcionPropiaResource(Inscripcion::query()->propiasDe($usuario)->findOrFail($inscripcion->getKey())))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
