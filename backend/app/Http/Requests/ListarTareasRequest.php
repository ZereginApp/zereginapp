<?php

namespace App\Http\Requests;

/**
 * Valida los filtros de GET /api/tareas (listarTareas): los comunes y con_plazas.
 */
class ListarTareasRequest extends FiltrosTareasRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            /* La regla boolean de Laravel no admite "true" ni "false", que es lo que envía Angular.
            El controlador lo lee con boolean(). */
            'con_plazas' => ['nullable', 'in:true,false,1,0'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [...parent::attributes(), 'con_plazas' => 'con plazas'];
    }
}
