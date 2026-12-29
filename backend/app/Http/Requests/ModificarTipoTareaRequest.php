<?php

namespace App\Http\Requests;

/**
 * Valida los datos de PATCH /api/admin/tipos-tarea/{tipoTarea} (modificarTipoTarea).
 */
class ModificarTipoTareaRequest extends CatalogoEntradaRequest
{
    protected function tabla(): string
    {
        return 'tipos_tarea';
    }

    /* Route model binding ya ha cargado el tipo: si no existiera, sería un 404. */
    protected function idQueSeRenombra(): ?int
    {
        return $this->route('tipoTarea')->id;
    }
}
