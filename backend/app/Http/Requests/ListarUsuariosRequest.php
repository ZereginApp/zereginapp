<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Valida los parámetros de GET /api/admin/usuarios (listarUsuarios).
 */
class ListarUsuariosRequest extends FormRequest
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
        return [
            /* TrimStrings quita los espacios, y si queda vacío llega como null: no filtra. El
            máximo limita también cuántas palabras, y por tanto condiciones, genera la búsqueda. */
            'buscar' => ['nullable', 'string', 'max:100'],

            /* En la URL todo llega como texto, y la regla boolean de Laravel no admite "true" ni
            "false", que es lo que envía Angular. El controlador lo lee con boolean(). */
            'incluir_bajas' => ['nullable', 'in:true,false,1,0'],
        ];
    }

    /**
     * Nombres legibles para los mensajes de error
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['buscar' => 'buscar', 'incluir_bajas' => 'incluir bajas'];
    }
}
