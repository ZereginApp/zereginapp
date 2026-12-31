<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\EmailEnMinusculas;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Valida los datos de POST /api/login (iniciarSesion) antes de llegar al controlador.
 * Si algo no es válido, Laravel responde 422 con los errores en "errors" y el controlador
 * no se ejecuta. El email no distingue mayúsculas.
 */
class IniciarSesionRequest extends FormRequest
{
    use EmailEnMinusculas;

    /**
     * Cualquiera puede intentar iniciar sesión: es la puerta de entrada. El límite de
     * intentos lo aplica el middleware throttle:login.
     */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'contrasena' => ['required', 'string'],
            'recordar' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Nombres legibles para los mensajes de error
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['contrasena' => 'contraseña'];
    }
}
