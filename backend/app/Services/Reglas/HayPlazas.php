<?php

namespace App\Services\Reglas;

use App\Enums\CodigoRegla;
use App\Enums\EstadoInscripcion;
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
        if ($tarea->admite_lista_espera) {
            return null;
        }

        /* Se cuentan siempre en la base de datos: un recuento cargado antes de bloquear la fila de la
        tarea podría estar desfasado. */
        $confirmados = $tarea->inscripciones()->where('estado', EstadoInscripcion::Confirmada)->count();

        return $confirmados >= $tarea->plazas_maximas
            ? new Regla(CodigoRegla::SinPlazas, 'No quedan plazas y la tarea no admite lista de espera.')
            : null;
    }
}
