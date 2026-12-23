<?php

namespace App\Http\Requests;

/**
 * Valida los datos de POST /api/admin/tipos-tarea (crearTipoTarea).
 */
class CrearTipoTareaRequest extends CatalogoEntradaRequest
{
    protected function tabla(): string
    {
        return 'tipos_tarea';
    }

    protected function idQueSeRenombra(): ?int
    {
        return null;
    }
}
