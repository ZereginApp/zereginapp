<?php

namespace App\Services;

use App\Enums\EstadoInscripcion;
use App\Models\Inscripcion;
use App\Models\Tarea;
use App\Models\Usuario;

/**
 * Los cambios en las inscripciones, escritos una sola vez para el miembro y para el administrador.
 *
 * No comprueba las reglas ni abre la transacción. Quien lo llama debe tener bloqueada la fila de la
 * tarea y haber comprobado antes ReglasInscripcion dentro de la misma transacción: si no, dos
 * peticiones a la vez podrían ocupar la misma plaza.
 */
class Inscripciones
{
    /**
     * Inscribe al miembro: confirmada si quedan plazas y, si no, al final de la lista de espera. Si
     * tenía una inscripción cancelada en la tarea, la reactiva, porque solo puede haber una por
     * tarea y miembro.
     */
    public function inscribir(Tarea $tarea, Usuario $usuario): Inscripcion
    {
        $quedanPlazas = $tarea->quedanPlazas();

        /* Se escriben todas las columnas, para que al reactivar no quede nada de la anterior: ni la
        fecha de cancelación, ni quien la creó, ni su antiguo puesto en la lista de espera. */
        return Inscripcion::query()->updateOrCreate(
            ['tarea_id' => $tarea->getKey(), 'usuario_id' => $usuario->getKey()],
            [
                'estado' => $quedanPlazas ? EstadoInscripcion::Confirmada : EstadoInscripcion::EnEspera,
                'origen' => 'usuario',
                'creada_por_id' => null,
                'en_espera_desde' => $quedanPlazas ? null : now(),
                'cancelada_at' => null,
            ],
        );
    }
}
