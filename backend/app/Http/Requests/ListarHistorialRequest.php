<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Valida los filtros de GET /api/admin/historial (listarHistorial).
 */
class ListarHistorialRequest extends FormRequest
{
    /**
     * La ruta va en el grupo admin, que ya rechaza a los miembros con 403.
     */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /* Sin exists: son filtros, y un id que no existe da una lista vacía. Uno vacío llega como
        null y no filtra. */
        return [
            'tarea_id' => ['nullable', 'integer'],
            'usuario_id' => ['nullable', 'integer'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['tarea_id' => 'tarea', 'usuario_id' => 'miembro'];
    }
}
