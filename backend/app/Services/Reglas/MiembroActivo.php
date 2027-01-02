<?php

namespace App\Services\Reglas;

use App\Enums\CodigoRegla;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Support\Regla;

/**
 * El miembro no está de baja.
 */
class MiembroActivo implements Comprobacion
{
    public function comprobar(Tarea $tarea, Usuario $usuario): ?Regla
    {
        return $usuario->estaActivo()
            ? null
            : new Regla(CodigoRegla::UsuarioDeBaja, 'El miembro está de baja.');
    }
}
