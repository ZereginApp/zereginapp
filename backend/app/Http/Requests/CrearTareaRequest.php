<?php

namespace App\Http\Requests;

/**
 * Valida los datos de POST /api/admin/tareas (crearTarea). Son obligatorios todos los campos
 * salvo antiguedad_minima, categoria_ids y admite_lista_espera.
 */
class CrearTareaRequest extends TareaEntradaRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $reglas = $this->reglasDeTarea();
        $reglas['inicio'][] = 'after:now';
        $reglas['plazas_maximas'][] = 'gte:plazas_minimas';

        return $reglas;
    }
}
