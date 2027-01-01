<?php

namespace App\Http\Requests;

/**
 * Valida los datos de POST /api/admin/tareas/{tarea}/participantes (anadirParticipante).
 */
class AnadirParticipanteRequest extends ConMotivoRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            /* También acepta a un miembro de baja: lo rechaza el controlador, con su propio código. */
            'usuario_id' => ['required', 'integer', 'exists:usuarios,id'],
            'confirmar' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['usuario_id' => 'miembro', 'confirmar' => 'confirmar'];
    }
}
