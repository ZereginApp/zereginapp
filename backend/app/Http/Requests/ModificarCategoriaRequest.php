<?php

namespace App\Http\Requests;

/**
 * Valida los datos de PATCH /api/admin/categorias/{categoria} (modificarCategoria).
 */
class ModificarCategoriaRequest extends CatalogoEntradaRequest
{
    protected function tabla(): string
    {
        return 'categorias';
    }

    /* Route model binding ya ha cargado la categoría: si no existiera, sería un 404. */
    protected function idQueSeRenombra(): ?int
    {
        return $this->route('categoria')->id;
    }
}
