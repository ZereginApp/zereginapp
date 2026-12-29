<?php

namespace App\Http\Requests;

/**
 * Valida los datos de POST /api/admin/categorias (crearCategoria).
 */
class CrearCategoriaRequest extends CatalogoEntradaRequest
{
    protected function tabla(): string
    {
        return 'categorias';
    }

    protected function idQueSeRenombra(): ?int
    {
        return null;
    }
}
