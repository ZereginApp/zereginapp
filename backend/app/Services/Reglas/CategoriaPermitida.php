<?php

namespace App\Services\Reglas;

use App\Enums\CodigoRegla;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Support\Regla;

/**
 * La categoría del miembro está entre las permitidas. Sin categorías, la tarea está abierta a todas.
 */
class CategoriaPermitida implements Comprobacion
{
    public function comprobar(Tarea $tarea, Usuario $usuario): ?Regla
    {
        $permitidas = $tarea->categoriasPermitidas()->pluck('categorias.id');

        return $permitidas->isEmpty() || $permitidas->contains($usuario->categoria_id)
            ? null
            : new Regla(CodigoRegla::CategoriaNoPermitida, 'La tarea no está abierta a la categoría del miembro.');
    }
}
