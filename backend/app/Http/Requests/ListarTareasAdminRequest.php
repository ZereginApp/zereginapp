<?php

namespace App\Http\Requests;

use App\Enums\EstadoTarea;
use Illuminate\Validation\Rule;

/**
 * Valida los filtros de GET /api/admin/tareas (listarTareasAdmin): los comunes y el estado.
 */
class ListarTareasAdminRequest extends FiltrosTareasRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'estado' => ['nullable', Rule::in(EstadoTarea::cases())],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [...parent::attributes(), 'estado' => 'estado'];
    }
}
