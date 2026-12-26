<?php

namespace App\Http\Requests;

use App\Enums\EstadoTarea;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Valida los filtros de GET /api/admin/tareas (listarTareasAdmin). Todos son opcionales: uno
 * vacío llega como null (ConvertEmptyStringsToNull) y no filtra.
 */
class ListarTareasAdminRequest extends FormRequest
{
    /**
     * La ruta va en el grupo admin, que ya rechaza a los miembros con 403.
     */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'estado' => ['nullable', Rule::in(EstadoTarea::cases())],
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
        return ['estado' => 'estado', 'dia' => 'día', 'tipo_tarea_id' => 'tipo de tarea'];
    }
}
