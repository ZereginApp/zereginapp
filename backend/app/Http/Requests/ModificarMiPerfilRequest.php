<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\EmailEnMinusculas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Valida los datos de PATCH /api/yo (modificarMiPerfil). Todos los campos son opcionales:
 * los que no se envían no cambian. Los demás campos (rol, categoria_id, anio_ingreso,
 * fecha_baja) no tienen regla, así que no llegan a validated() y se ignoran (RF02.4).
 */
class ModificarMiPerfilRequest extends FormRequest
{
    use EmailEnMinusculas;

    /**
     * La ruta va detrás de auth:sanctum y activo, y cada usuario solo modifica sus datos.
     */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /* "sometimes" solo valida el campo si se envía; "required" impide enviarlo vacío o null. */
        return [
            'nombre' => ['sometimes', 'required', 'string', 'max:100'],
            'apellidos' => ['sometimes', 'required', 'string', 'max:150'],
            'email' => [
                'sometimes', 'required', 'string', 'email', 'max:190',
                /* Reenviar el propio email no es un error. */
                Rule::unique('usuarios', 'email')->ignore($this->user()->id),
            ],
        ];
    }

    /**
     * Nombres legibles para los mensajes de error
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        /* Las traducciones dicen "correo electrónico"; la interfaz usa "email". */
        return ['email' => 'email'];
    }
}
