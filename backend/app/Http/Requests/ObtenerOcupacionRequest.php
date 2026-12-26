<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Valida los ids de GET /api/tareas/ocupacion (obtenerOcupacion): un texto con números separados
 * por comas (ids=1,2,3).
 */
class ObtenerOcupacionRequest extends FormRequest
{
    /** Limita el tamaño de la consulta. */
    private const int MAXIMO_IDS = 100;

    /**
     * Cualquier miembro. Las tareas que no puede ver se omiten en la consulta.
     */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            /* Con bail, solo se cuentan los ids si el formato es correcto. */
            'ids' => ['bail', 'required', 'string', 'regex:/^\d+(,\d+)*$/', function (string $campo, string $valor, Closure $rechazar) {
                if (count(explode(',', $valor)) > self::MAXIMO_IDS) {
                    $rechazar('No se puede consultar la ocupación de más de '.self::MAXIMO_IDS.' tareas a la vez.');
                }
            }],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $formato = 'El campo ids debe ser una lista de números separados por comas, como 1,2,3.';

        return ['ids.string' => $formato, 'ids.regex' => $formato];
    }

    /**
     * Nombres legibles para los mensajes de error
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['ids' => 'ids'];
    }

    /**
     * Los ids ya validados, como números.
     *
     * @return list<int>
     */
    public function ids(): array
    {
        return array_map(intval(...), explode(',', $this->validated('ids')));
    }
}
