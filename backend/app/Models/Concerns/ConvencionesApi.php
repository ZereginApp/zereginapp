<?php

namespace App\Models\Concerns;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * Convenciones del contrato que dependen del modelo: el formato y la zona horaria de las fechas
 * y el tamaño de página. Lo usan todos los modelos. Es un trait y no un modelo base porque
 * Usuario extiende Authenticatable.
 */
trait ConvencionesApi
{
    /**
     * Fechas de toArray() y toJson(). Laravel las formatea aquí con toJSON(), que las pasa a UTC
     * e ignora Date::serializeUsing(). Por eso se delega en jsonSerialize(), que sí lo usa: el
     * formato se define una sola vez, en AppServiceProvider.
     */
    protected function serializeDate(DateTimeInterface $date): string
    {
        return Carbon::instance($date)->jsonSerialize();
    }

    /**
     * Fechas que se guardan en el modelo (atributos con cast de fecha y marcas de tiempo). Laravel
     * las escribe con la hora de su propio desfase, así que 2027-08-05T08:00:00Z se guardaría como
     * 08:00. Aquí se pasan antes a hora de Madrid, que es como se guardan todas las fechas. No se
     * aplica a las fechas que se pasan a las consultas (where): esas se convierten a mano.
     */
    public function fromDateTime($value)
    {
        /* null y la cadena vacía se devuelven tal cual, sin convertir. */
        if (empty($value)) {
            return $value;
        }

        return $this->asDateTime($value)
            ->toImmutable()
            ->setTimezone(config('app.timezone'))
            ->format($this->getDateFormat());
    }

    /** Elementos por página de paginate() cuando no se indican (Laravel usa 15). */
    public function getPerPage(): int
    {
        return 20;
    }
}
