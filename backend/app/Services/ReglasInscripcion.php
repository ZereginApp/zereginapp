<?php

namespace App\Services;

use App\Models\Tarea;
use App\Models\Usuario;
use App\Services\Reglas\AntiguedadSuficiente;
use App\Services\Reglas\CategoriaPermitida;
use App\Services\Reglas\DentroDePlazo;
use App\Services\Reglas\HayPlazas;
use App\Services\Reglas\MiembroActivo;
use App\Services\Reglas\NoInscrito;
use App\Services\Reglas\SinSolapamiento;
use App\Services\Reglas\TareaPublicada;
use App\Support\Regla;

/**
 * Las reglas de inscripción (RF05.2), escritas una sola vez para el detalle de la tarea, la
 * inscripción del miembro y las acciones del administrador.
 *
 * Solo responde: no guarda nada, no bloquea filas ni lanza excepciones. Quien vaya a guardar la
 * inscripción debe llamarlo dentro de una transacción con la fila de la tarea bloqueada, para que
 * las plazas no cambien entre la comprobación y el guardado.
 */
class ReglasInscripcion
{
    /** En el orden en que se devuelven. NoInscrito va aparte. */
    private const array COMPROBACIONES = [
        MiembroActivo::class,
        TareaPublicada::class,
        DentroDePlazo::class,
        AntiguedadSuficiente::class,
        CategoriaPermitida::class,
        SinSolapamiento::class,
        HayPlazas::class,
    ];

    /**
     * Todas las reglas que incumple el miembro en la tarea; una lista vacía significa que puede
     * inscribirse, aunque sea en la lista de espera. Cuáles puede saltarse un administrador lo dice
     * CodigoRegla::esConfirmable().
     *
     * @return list<Regla>
     */
    public function incumplidas(Tarea $tarea, Usuario $usuario): array
    {
        /* Es la única que se devuelve: a quien ya ocupa una plaza no se le dice que no quedan. */
        $yaInscrito = (new NoInscrito)->comprobar($tarea, $usuario);

        if ($yaInscrito !== null) {
            return [$yaInscrito];
        }

        $incumplidas = [];
        foreach (self::COMPROBACIONES as $comprobacion) {
            $regla = (new $comprobacion)->comprobar($tarea, $usuario);

            if ($regla !== null) {
                $incumplidas[] = $regla;
            }
        }

        return $incumplidas;
    }
}
