<?php

namespace App\Services\Reglas;

use App\Models\Tarea;
use App\Models\Usuario;
use App\Support\Regla;

/**
 * Una regla de inscripción. Solo responde: no guarda nada ni lanza excepciones, así que
 * se puede usar también para informar. Los mensajes no se dirigen al miembro, porque también los
 * lee el administrador que actúa sobre él.
 */
interface Comprobacion
{
    /** La regla incumplida, o null si se cumple. */
    public function comprobar(Tarea $tarea, Usuario $usuario): ?Regla;
}
