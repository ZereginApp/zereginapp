<?php

namespace App\Http\Resources;

use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Esquema UsuarioResumen del contrato: lo mínimo para identificar a una persona dentro de otro
 * recurso, sin el email.
 *
 * @mixin Usuario
 */
class UsuarioResumenResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'apellidos' => $this->apellidos,
        ];
    }
}
