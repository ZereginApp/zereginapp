<?php

namespace App\Http\Requests;

use App\Models\Tarea;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

/**
 * Valida los datos de PATCH /api/admin/tareas/{tarea} (modificarTarea). Todos los campos son
 * opcionales: los que no se envían no cambian. Las fechas y las plazas se comparan con los
 * valores finales, es decir, lo enviado y, si no se envía, lo guardado.
 *
 * Lo guardado se lee antes de que el controlador bloquee la fila. Si otro administrador cambia
 * las fechas o las plazas de la misma tarea justo en medio, se habrá comparado con un valor
 * antiguo: las restricciones CHECK impiden guardar datos incoherentes, pero la respuesta sería un
 * 500. Se acepta a propósito, porque es muy improbable.
 */
class ModificarTareaRequest extends TareaEntradaRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        /* "sometimes" solo valida el campo si se envía; el "required" de la base impide enviarlo
        vacío o null. Las reglas que comparan con inicio no fallan si inicio no se envía. */
        return [
            ...array_map(fn (array $reglas) => ['sometimes', ...$reglas], $this->reglasDeTarea()),
            'confirmar' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<int, \Closure> */
    public function after(): array
    {
        return [
            ...parent::after(),
            $this->comprobarInicioFuturo(...),
            $this->comprobarPlazas(...),
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [...parent::attributes(), 'confirmar' => 'confirmar'];
    }

    protected function fechaFinal(string $campo): string
    {
        return $this->has($campo) ? parent::fechaFinal($campo) : Tarea::fechaComoSeGuarda($this->tarea()->$campo);
    }

    /**
     * inicio solo tiene que ser futuro si cambia: así se puede corregir una tarea ya empezada
     * aunque el formulario reenvíe todos los campos. Se compara tal como se guarda, no como
     * texto: 08:00Z y las 10:00 guardadas en hora de Madrid son el mismo valor.
     */
    private function comprobarInicioFuturo(Validator $validator): void
    {
        if (! $this->has('inicio') || $validator->errors()->has('inicio')) {
            return;
        }

        $cambia = $this->fechaFinal('inicio') !== Tarea::fechaComoSeGuarda($this->tarea()->inicio);

        if ($cambia && Carbon::parse($this->input('inicio'))->lessThanOrEqualTo(now())) {
            $validator->errors()->add('inicio', self::MENSAJE_INICIO_PASADO);
        }
    }

    /**
     * La regla gte de Laravel fallaría siempre que solo se enviara plazas_maximas. El error sale
     * en un campo enviado.
     */
    private function comprobarPlazas(Validator $validator): void
    {
        $campos = ['plazas_minimas', 'plazas_maximas'];

        if (! $this->hasAny($campos) || $validator->errors()->hasAny($campos)) {
            return;
        }

        $minimas = (int) $this->input('plazas_minimas', $this->tarea()->plazas_minimas);
        $maximas = (int) $this->input('plazas_maximas', $this->tarea()->plazas_maximas);

        if ($maximas >= $minimas) {
            return;
        }

        if ($this->has('plazas_maximas')) {
            $validator->errors()->add('plazas_maximas', "El campo plazas máximas debe ser como mínimo {$minimas}.");
        } else {
            $validator->errors()->add('plazas_minimas', "El campo plazas mínimas debe ser como máximo {$maximas}.");
        }
    }

    private function tarea(): Tarea
    {
        /** @var Tarea $tarea */
        $tarea = $this->route('tarea');

        return $tarea;
    }
}
