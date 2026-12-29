<?php

namespace App\Http\Requests;

/**
 * Valida los datos de POST /api/admin/usuarios (crearUsuario). Todos los campos son
 * obligatorios. contrasena_provisional está exceptuada de TrimStrings en bootstrap/app.php.
 */
class CrearUsuarioRequest extends UsuarioEntradaRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            /* Se utiliza el spread operator para incluir las reglas del padre y añadir
            posteriormente las reglas específicas del request */
            ...$this->reglasDeUsuario(),
            /* El mismo mínimo que una contraseña nueva en cambiarMiContrasena. */
            'contrasena_provisional' => ['required', 'string', 'min:8'],
        ];
    }

    /**
     * Nombres legibles para los mensajes de error
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        /* Se utiliza el spread operator para incluir los atributos del padre y añadir
        posteriormente los atributos específicos del request */
        return [...parent::attributes(), 'contrasena_provisional' => 'contraseña provisional'];
    }
}
