<?php

namespace App\Services\Reglas;

use App\Enums\CodigoRegla;
use App\Enums\EstadoInscripcion;
use App\Enums\EstadoTarea;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Support\Regla;
use Illuminate\Database\Eloquent\Builder;

/**
 * El miembro no tiene otra inscripción confirmada en un horario que se cruza con el de la tarea. Las
 * que están en espera no cuentan.
 */
class SinSolapamiento implements Comprobacion
{
    public function comprobar(Tarea $tarea, Usuario $usuario): ?Regla
    {
        /* Con comparaciones estrictas, dos tareas seguidas no se solapan: una puede acabar a las 12:00
        y la otra empezar a las 12:00. La relación deja fuera las eliminadas (SoftDeletes). */
        $haySolapamiento = $usuario->inscripciones()
            ->where('estado', EstadoInscripcion::Confirmada)
            ->where('tarea_id', '!=', $tarea->getKey())
            ->whereHas('tarea', fn (Builder $otra) => $otra
                ->where('estado', '!=', EstadoTarea::Cancelada)
                ->where('inicio', '<', $tarea->fin)
                ->where('fin', '>', $tarea->inicio))
            ->exists();

        /* No dice cuál es la otra tarea: puede ser un borrador, que el miembro no ve. */
        return $haySolapamiento
            ? new Regla(CodigoRegla::Solapamiento, 'Hay otra inscripción confirmada en un horario que se solapa con el de la tarea.')
            : null;
    }
}
