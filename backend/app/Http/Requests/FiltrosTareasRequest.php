<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Filtros comunes a los dos listados de tareas: el del administrador y el catálogo de los
 * miembros. Todos son opcionales: uno vacío llega como null (ConvertEmptyStringsToNull) y no
 * filtra. Cada endpoint tiene su FormRequest, que añade sus propios filtros.
 */
abstract class FiltrosTareasRequest extends FormRequest
{
    /**
     * El acceso lo deciden los middleware del grupo de cada ruta.
     */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            /* Un día del calendario, sin hora ni desfase. */
            'dia' => ['nullable', 'date_format:Y-m-d'],
            /* Sin exists: es un filtro, y un tipo que no existe da una lista vacía. */
            'tipo_tarea_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * El mensaje por defecto mostraría el formato de PHP (Y-m-d).
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['dia.date_format' => 'El campo día debe ser una fecha sin hora, como 2027-08-05.'];
    }

    /**
     * Nombres legibles para los mensajes de error
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['dia' => 'día', 'tipo_tarea_id' => 'tipo de tarea'];
    }
}
