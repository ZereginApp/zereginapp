<?php

namespace App\Services\Reglas;

use App\Enums\CodigoRegla;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Support\Regla;

/**
 * El miembro no tiene otra inscripción confirmada en un horario que se cruza con el de la tarea. Las
 * que están en espera no cuentan.
 */
class SinSolapamiento implements Comprobacion
{
    public function comprobar(Tarea $tarea, Usuario $usuario): ?Regla
    {
        /* No dice cuál es la otra tarea: puede ser un borrador, que el miembro no ve. */
        return $usuario->inscripciones()->solapadasCon($tarea)->exists()
            ? new Regla(CodigoRegla::Solapamiento, 'Hay otra inscripción confirmada en un horario que se solapa con el de la tarea.')
            : null;
    }
}
