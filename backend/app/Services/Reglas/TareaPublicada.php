<?php

namespace App\Services\Reglas;

use App\Enums\CodigoRegla;
use App\Enums\EstadoTarea;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Support\Regla;

/**
 * La tarea está publicada.
 */
class TareaPublicada implements Comprobacion
{
    public function comprobar(Tarea $tarea, Usuario $usuario): ?Regla
    {
        return $tarea->estado === EstadoTarea::Publicada
            ? null
            : new Regla(CodigoRegla::TareaNoPublicada, 'La tarea no está publicada.');
    }
}
