<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Valida los datos de POST /api/admin/usuarios/{usuario}/reactivar (reactivarUsuario): el
 * motivo, que queda en el historial.
 */
class ReactivarUsuarioRequest extends FormRequest
{
    /**
     * La ruta va en el grupo admin, que ya comprueba el rol.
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
