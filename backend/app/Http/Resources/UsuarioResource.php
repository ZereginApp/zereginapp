<?php

namespace App\Http\Resources;

use App\Models\Usuario;
use Illuminate\Http\Request;

/**
 * Esquema Usuario del contrato: UsuarioActual más los datos que solo ve el administrador.
 * Extiende UsuarioActualResource igual que el contrato hace allOf de UsuarioActual, así que
 * un campo nuevo del perfil aparece en los dos.
 *
 * @mixin Usuario
 */
class UsuarioResource extends UsuarioActualResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            /* Null si está activo. */
            'fecha_baja' => $this->fecha_baja,
            'created_at' => $this->created_at,
        ]);
    }
}
