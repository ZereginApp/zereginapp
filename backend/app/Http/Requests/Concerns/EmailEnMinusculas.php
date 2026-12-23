<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Support\Str;

/**
 * Pasa el email a minúsculas antes de validarlo, como lo guarda el mutator de Usuario. Así la
 * regla unique y la búsqueda del inicio de sesión comparan lo mismo que hay en la tabla, también
 * en SQLite, que distingue mayúsculas.
 */
trait EmailEnMinusculas
{
    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        /* Si no es texto, se deja tal cual para que la regla "string" dé el error. */
        if (is_string($email)) {
            $this->merge(['email' => Str::lower($email)]);
        }
    }
}
