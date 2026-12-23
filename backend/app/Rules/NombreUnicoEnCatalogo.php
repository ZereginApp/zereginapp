<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * El nombre no se repite en su catálogo (categorias, tipos_tarea), sin distinguir mayúsculas.
 *
 * La regla unique de Laravel compara tal cual: MySQL no distingue mayúsculas, pero SQLite sí,
 * así que las pruebas y producción se comportarían distinto. Aquí se compara en minúsculas.
 * Los espacios del principio y del final ya los quita TrimStrings.
 */
class NombreUnicoEnCatalogo implements ValidationRule
{
    /**
     * @param  string  $tabla  Tabla del catálogo, con su columna "nombre".
     * @param  int|null  $ignorar  Id del elemento que se renombra, que puede repetir su nombre.
     */
    public function __construct(private string $tabla, private ?int $ignorar = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        /* Si no es texto, ya falla la regla "string". */
        if (! is_string($value)) {
            return;
        }

        /* En MySQL, la comparación usa la colación de la columna (utf8mb4_unicode_ci), que
        tampoco distingue tildes: «blúsa» choca con «blusa». En SQLite, LOWER() solo pasa a
        minúsculas las letras ASCII: «ÑESKA» guardada no coincide con «ñeska». Las pruebas
        usan nombres ASCII; producción, con MySQL, no tiene esa limitación. */
        $existe = DB::table($this->tabla)
            ->whereRaw('LOWER(nombre) = ?', [Str::lower($value)])
            ->when($this->ignorar !== null, fn ($consulta) => $consulta->where('id', '!=', $this->ignorar))
            ->exists();

        if ($existe) {
            $fail('validation.unique')->translate();
        }
    }
}
