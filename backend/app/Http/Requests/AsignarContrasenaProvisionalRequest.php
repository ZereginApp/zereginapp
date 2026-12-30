<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Valida los datos de PUT /api/admin/usuarios/{usuario}/contrasena-provisional
 * (asignarContrasenaProvisional). contrasena_provisional está exceptuada de TrimStrings en
 * bootstrap/app.php.
 */
class AsignarContrasenaProvisionalRequest extends FormRequest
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
        /* El mismo mínimo que en el alta y en cambiarMiContrasena. */
        return ['contrasena_provisional' => ['required', 'string', 'min:8']];
    }

    /**
     * Nombres legibles para los mensajes de error
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['contrasena_provisional' => 'contraseña provisional'];
    }
}
