<?php

namespace App\Services\Reglas;

use App\Enums\CodigoRegla;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Support\Regla;

/**
 * No ha vencido el plazo de inscripción. El instante exacto del límite todavía vale.
 */
class DentroDePlazo implements Comprobacion
{
    public function comprobar(Tarea $tarea, Usuario $usuario): ?Regla
    {
        return now()->greaterThan($tarea->limite_inscripcion)
            ? new Regla(CodigoRegla::FueraDePlazo, 'Ha vencido el plazo de inscripción.')
            : null;
    }
}
