<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\EmailEnMinusculas;
use App\Models\Usuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Esquema UsuarioEntrada del contrato: las reglas comunes del alta (crearUsuario) y de la
 * modificación por el administrador (modificarUsuario). fecha_baja no tiene regla, así que no
 * llega a validated() y se ignora: la baja y la reactivación tienen sus propias operaciones.
 */
abstract class UsuarioEntradaRequest extends FormRequest
{
    use EmailEnMinusculas;

    /**
     * Las rutas van en el grupo admin, que ya comprueba el rol.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Reglas de los seis campos, todos obligatorios.
     *
     * @param  Usuario|null  $ignorar  Miembro que se modifica, para que reenviar su email no sea un error.
     * @return array<string, array<int, mixed>>
     */
    protected function reglasDeUsuario(?Usuario $ignorar = null): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:150'],
            /* Sin filtrar por fecha_baja: el email de un miembro de baja tampoco se puede repetir. */
            'email' => ['required', 'string', 'email', 'max:190', Rule::unique('usuarios', 'email')->ignore($ignorar?->id)],
            'rol' => ['required', Rule::in(['admin', 'miembro'])],
            'categoria_id' => ['required', 'integer', 'exists:categorias,id'],
            /* 1901 es el primer año del tipo YEAR de MySQL. El máximo se calcula en cada petición. */
            'anio_ingreso' => ['required', 'integer', 'min:1901', 'max:'.now()->year],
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
