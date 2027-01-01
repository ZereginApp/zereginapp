<?php

namespace App\Http\Requests;

use App\Models\Tarea;
use Illuminate\Validation\Rule;

/**
 * Valida los datos de POST /api/admin/tareas/{tarea}/participantes/{usuario}/mover
 * (moverParticipante).
 */
class MoverParticipanteRequest extends ConMotivoRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Tarea $origen */
        $origen = $this->route('tarea');

        return [
            ...parent::rules(),
            /* También acepta una tarea cancelada: la rechaza el controlador, con su propio código. */
            'tarea_destino_id' => ['required', 'integer', Rule::notIn([$origen->id]), Rule::exists('tareas', 'id')->withoutTrashed()],
            'confirmar' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['tarea_destino_id' => 'tarea de destino', 'confirmar' => 'confirmar'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['tarea_destino_id.not_in' => 'La tarea de destino debe ser distinta de la de origen.'];
    }
}
