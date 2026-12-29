<?php

namespace App\Services\Reglas;

use App\Enums\CodigoRegla;
use App\Enums\EstadoInscripcion;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Support\Regla;

/**
 * El miembro no tiene una inscripción activa, confirmada o en espera, en la tarea.
 */
class NoInscrito implements Comprobacion
{
    public function comprobar(Tarea $tarea, Usuario $usuario): ?Regla
    {
        $yaInscrito = $tarea->inscripciones()
            ->whereBelongsTo($usuario)
            ->whereIn('estado', [EstadoInscripcion::Confirmada, EstadoInscripcion::EnEspera])
            ->exists();

        return $yaInscrito
            ? new Regla(CodigoRegla::YaInscrito, 'Ya hay una inscripción activa en la tarea.')
            : null;
    }
}
