<?php

namespace App\Http\Resources;

use App\Models\Categoria;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Esquema Categoria del contrato. Lo usan GET /api/categorias y, anidado, UsuarioActual.
 *
 * Los campos se enumeran uno a uno (lista blanca): una columna nueva de la tabla
 * categorias no aparece en la API hasta que se añade aquí.
 *
 * @mixin Categoria
 */
class CategoriaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
        ];
    }
}
