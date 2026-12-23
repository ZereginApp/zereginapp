<?php

namespace App\Http\Requests;

use App\Models\Usuario;

/**
 * Valida los datos de PATCH /api/admin/usuarios/{usuario} (modificarUsuario). Todos los campos
 * son opcionales: los que no se envían no cambian.
 */
class ModificarUsuarioRequest extends UsuarioEntradaRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Usuario $usuario */
        $usuario = $this->route('usuario');

        /* "sometimes" solo valida el campo si se envía; el "required" de la base impide enviarlo
        vacío o null. */
        return array_map(
            fn (array $reglas) => ['sometimes', ...$reglas],
            $this->reglasDeUsuario($usuario),
        );
    }
}
