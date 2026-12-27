<?php

namespace App\Http\Requests;

use App\Models\Usuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Valida los datos de PATCH /api/admin/usuarios/{usuario} (modificarUsuario). Todos los campos
 * son opcionales: los que no se envían no cambian. fecha_baja no tiene regla, así que no llega
 * a validated() y se ignora: la baja y la reactivación tienen sus propias operaciones.
 */
class ModificarUsuarioRequest extends FormRequest
{
    /**
     * La ruta va en el grupo admin, que ya comprueba el rol.
     */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Usuario $usuario */
        $usuario = $this->route('usuario');

        /* "sometimes" solo valida el campo si se envía; "required" impide enviarlo vacío o null. */
        return [
            'nombre' => ['sometimes', 'required', 'string', 'max:100'],
            'apellidos' => ['sometimes', 'required', 'string', 'max:150'],
            'email' => [
                'sometimes', 'required', 'string', 'email', 'max:190',
                /* Reenviar el email del propio miembro no es un error. */
                Rule::unique('usuarios', 'email')->ignore($usuario->id),
            ],
            'rol' => ['sometimes', 'required', Rule::in(['admin', 'miembro'])],
            'categoria_id' => ['sometimes', 'required', 'integer', 'exists:categorias,id'],
            /* 1901 es el primer año del tipo YEAR de MySQL. El máximo se calcula en cada petición. */
            'anio_ingreso' => ['sometimes', 'required', 'integer', 'min:1901', 'max:'.now()->year],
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
        return [
            'email' => 'email',
            'categoria_id' => 'categoría',
            'anio_ingreso' => 'año de ingreso',
        ];
    }
}
