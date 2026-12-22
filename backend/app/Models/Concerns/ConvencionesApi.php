<?php

namespace App\Models\Concerns;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * Convenciones del contrato que dependen del modelo: el formato de las fechas y el tamaño de
 * página. Lo usan todos los modelos. Es un trait y no un modelo base porque Usuario extiende
 * Authenticatable.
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

    /** Elementos por página de paginate() cuando no se indican (Laravel usa 15). */
    public function getPerPage(): int
    {
        return 20;
    }
}
