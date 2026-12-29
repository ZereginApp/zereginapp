<?php

namespace App\Services\Reglas;

use App\Enums\CodigoRegla;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Support\Regla;

/**
 * El miembro tiene la antigüedad mínima en el año en que empieza la tarea, no en el actual: las
 * tareas se publican meses antes de las fiestas.
 */
class AntiguedadSuficiente implements Comprobacion
{
    public function comprobar(Tarea $tarea, Usuario $usuario): ?Regla
    {
        $minima = $tarea->antiguedad_minima ?? 0;

        return $usuario->antiguedad($tarea->inicio->year) < $minima
            ? new Regla(CodigoRegla::AntiguedadInsuficiente, "La tarea exige una antigüedad mínima de {$minima} ".($minima === 1 ? 'año.' : 'años.'))
            : null;
    }
}
