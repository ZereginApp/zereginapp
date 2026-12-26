<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Base de las acciones del administrador que exigen un motivo (esquema ConMotivo del contrato),
 * que queda en el historial. Las que reciban más datos añaden sus reglas a las de parent::rules().
 */
abstract class ConMotivoRequest extends FormRequest
{
    /**
     * Las rutas van en el grupo admin, que ya comprueba el rol.
     */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /* TrimStrings y ConvertEmptyStringsToNull convierten un motivo de solo espacios en null,
        así que "required" también lo rechaza. */
        return ['motivo' => ['required', 'string', 'max:1000']];
    }
}
