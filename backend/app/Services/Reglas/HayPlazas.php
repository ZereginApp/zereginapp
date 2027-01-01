<?php

namespace App\Services\Reglas;

use App\Enums\CodigoRegla;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Support\Regla;

/**
 * Quedan plazas o la tarea admite lista de espera.
 */
class HayPlazas implements Comprobacion
{
    public function comprobar(Tarea $tarea, Usuario $usuario): ?Regla
    {
        return $tarea->admite_lista_espera || $tarea->quedanPlazas()
            ? null
            : new Regla(CodigoRegla::SinPlazas, 'No quedan plazas y la tarea no admite lista de espera.');
    }
}
