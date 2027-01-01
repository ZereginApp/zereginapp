<?php

namespace App\Http\Requests;

use App\Enums\EstadoInscripcion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Valida los filtros de GET /api/yo/inscripciones (listarMisInscripciones). Los dos son opcionales:
 * uno vacío llega como null (ConvertEmptyStringsToNull) y no filtra.
 */
class ListarMisInscripcionesRequest extends FormRequest
{
    /**
     * El acceso lo deciden los middleware del grupo de la ruta.
     */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'estado' => ['nullable', Rule::enum(EstadoInscripcion::class)],
            /* Como con_plazas en el catálogo: la regla boolean de Laravel no admite "true" ni "false",
            que es lo que envía Angular. El controlador lo lee con boolean(). */
            'futuras' => ['nullable', 'in:true,false,1,0'],
        ];
    }

    /**
     * Nombres legibles para los mensajes de error
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['estado' => 'estado', 'futuras' => 'futuras'];
    }
}
