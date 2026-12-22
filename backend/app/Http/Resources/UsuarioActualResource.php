<?php

namespace App\Http\Resources;

use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Esquema UsuarioActual del contrato: los datos que el usuario ve de sí mismo
 * (GET /api/yo y la respuesta de POST /api/login). Laravel lo envuelve en "data".
 *
 * Los campos se enumeran uno a uno (lista blanca): una columna nueva de la tabla
 * usuarios no aparece en la API hasta que se añade aquí.
 *
 * @mixin Usuario
 */
class UsuarioActualResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'apellidos' => $this->apellidos,
            'email' => $this->email,
            'rol' => $this->rol,

            /* Objeto completo para que el frontend muestre el nombre sin otra petición.
            Conviene cargarla antes con load('categoria'); nunca es null, porque la
            columna categoria_id es obligatoria. Sin whenLoaded(): si no se ha cargado, se
            consulta, para que el campo no desaparezca de la respuesta. */
            'categoria' => new CategoriaResource($this->categoria),
            'anio_ingreso' => $this->anio_ingreso,
            /* No se guarda en la base de datos: se calcula a partir de anio_ingreso. */
            'antiguedad' => $this->antiguedad(),
        ];
    }
}
