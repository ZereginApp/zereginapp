<?php

namespace App\Services;

use App\Enums\EstadoInscripcion;
use App\Enums\EstadoTarea;
use App\Models\Inscripcion;
use App\Models\Tarea;
use App\Models\Usuario;

/**
 * Los cambios en las inscripciones, escritos una sola vez para el miembro y para el administrador.
 *
 * No abre la transacción. Quien lo llama debe tener bloqueada la fila de la tarea y haber comprobado
 * antes, dentro de la misma transacción, que el cambio está permitido (ReglasInscripcion): si no, dos
 * peticiones a la vez podrían ocupar la misma plaza.
 */
class Inscripciones
{
    /**
     * Inscribe al miembro: confirmada si quedan plazas y, si no, al final de la lista de espera. Si
     * tenía una inscripción cancelada en la tarea, la reactiva, porque solo puede haber una por
     * tarea y miembro.
     *
     * @param  Usuario|null  $administrador  Quien lo inscribe, si no se inscribe el propio miembro.
     */
    public function inscribir(Tarea $tarea, Usuario $usuario, ?Usuario $administrador = null): Inscripcion
    {
        $quedanPlazas = $tarea->quedanPlazas();
        $ahora = now();

        $inscripcion = Inscripcion::query()->firstOrNew(['tarea_id' => $tarea->getKey(), 'usuario_id' => $usuario->getKey()]);

        /* Se escriben todas las columnas, para que al reactivar no quede nada de la anterior: ni la
        fecha de cancelación, ni quien la creó, ni su antiguo puesto en la lista de espera. */
        $inscripcion->fill([
            'estado' => $quedanPlazas ? EstadoInscripcion::Confirmada : EstadoInscripcion::EnEspera,
            'origen' => $administrador === null ? 'usuario' : 'admin',
            'creada_por_id' => $administrador?->getKey(),
            'en_espera_desde' => $quedanPlazas ? null : $ahora,
            'cancelada_at' => null,
        ]);
        /* Tampoco la fecha de inscripción, que ordena a los participantes. Va aparte porque no está en
        $fillable, y Laravel solo la pone al crear la fila. */
        $inscripcion->created_at = $ahora;
        $inscripcion->save();

        return $inscripcion;
    }

    /**
     * Cancela una inscripción activa. Si estaba confirmada, su plaza pasa a la lista de espera.
     */
    public function cancelar(Inscripcion $inscripcion, Tarea $tarea): void
    {
        $liberaPlaza = $inscripcion->estado === EstadoInscripcion::Confirmada;

        $inscripcion->cancelar();

        if ($liberaPlaza) {
            $this->promocionar($tarea);
        }
    }

    /**
     * Llena todas las plazas libres con la lista de espera, por orden de llegada. Se salta a
     * quien tiene otra inscripción confirmada que se solapa, que sigue en espera. No mira el plazo de
     * inscripción, los requisitos ni si la tarea admite todavía lista de espera. No queda en el
     * historial, porque no es una acción de un administrador.
     *
     * Todo se lee con bloqueo: en MySQL, una lectura normal vería los datos de antes de esperar al
     * bloqueo del miembro, y no la inscripción que acaba de confirmar en otra tarea. El miembro se
     * bloquea después de la tarea, al revés que en el resto, porque hasta entonces no se sabe quién
     * es: quien llame a este método debe repetir la transacción si hay un interbloqueo (attempts: 3).
     */
    public function promocionar(Tarea $tarea): void
    {
        if ($tarea->estado === EstadoTarea::Cancelada || $tarea->inicio->lessThanOrEqualTo(now())) {
            return;
        }

        $confirmadas = $tarea->inscripciones()->where('estado', EstadoInscripcion::Confirmada)->lockForUpdate()->count();
        $libres = $tarea->plazas_maximas - $confirmadas;

        if ($libres <= 0) {
            return;
        }

        $enEspera = $tarea->inscripciones()
            ->where('estado', EstadoInscripcion::EnEspera)
            ->orderBy('en_espera_desde')
            /* El mismo desempate que en Inscripcion::conPosicionEspera(). */
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($enEspera as $inscripcion) {
            $miembro = Usuario::query()->lockForUpdate()->findOrFail($inscripcion->usuario_id);

            if ($miembro->inscripciones()->solapadasCon($tarea)->lockForUpdate()->exists()) {
                continue;
            }

            $inscripcion->confirmar();

            if (--$libres === 0) {
                return;
            }
        }
    }
}
