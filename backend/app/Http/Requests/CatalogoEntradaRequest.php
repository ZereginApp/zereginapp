<?php

namespace App\Http\Requests;

use App\Rules\NombreUnicoEnCatalogo;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Esquema CatalogoEntrada del contrato, común a crear y renombrar categorías y tipos de tarea.
 * Cada endpoint tiene su FormRequest, que solo indica la tabla y, al renombrar, qué id ignorar.
 */
abstract class CatalogoEntradaRequest extends FormRequest
{
    /** Tabla del catálogo en la que el nombre debe ser único. */
    abstract protected function tabla(): string;

    /** Id del elemento que se renombra, o null al crear. */
    abstract protected function idQueSeRenombra(): ?int;

    /**
     * Las rutas van en el grupo admin, que ya rechaza a los miembros con 403.
     */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nombre' => [
                'required', 'string', 'max:100',
                new NombreUnicoEnCatalogo($this->tabla(), $this->idQueSeRenombra()),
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
        return ['nombre' => 'nombre'];
    }
}
