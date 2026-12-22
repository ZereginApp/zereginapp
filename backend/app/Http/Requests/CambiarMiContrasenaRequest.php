<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Valida los datos de PUT /api/yo/contrasena (cambiarMiContrasena). Los campos de
 * contraseña están exceptuados de TrimStrings en bootstrap/app.php.
 */
class CambiarMiContrasenaRequest extends FormRequest
{
    /**
     * La ruta va detrás de auth:sanctum y activo, y cada usuario solo cambia la suya. El
     * límite de intentos lo aplica el middleware throttle:cambiar-contrasena.
     */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            /* Guard "web" explícito, el que gestiona la sesión, como en SesionController. */
            'contrasena_actual' => ['required', 'string', 'current_password:web'],

            /* "confirmed" busca el campo contrasena_confirmation. Como contrasena_actual ya
            tiene que ser la correcta, "different" impide repetir la contraseña actual. */
            'contrasena' => ['required', 'string', 'min:8', 'confirmed', 'different:contrasena_actual'],
        ];
    }

    /**
     * Nombres legibles para los mensajes de error
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'contrasena_actual' => 'contraseña actual',
            'contrasena' => 'contraseña',
            'contrasena_confirmation' => 'confirmación de la contraseña',
        ];
    }
}
