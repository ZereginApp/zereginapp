<?php

namespace App\Enums;

/**
 * Esquema EstadoTarea del contrato. Son los mismos valores que admite la restricción CHECK de
 * tareas en MySQL: un estado nuevo necesita también una migración que la amplíe.
 */
enum EstadoTarea: string
{
    case Borrador = 'borrador';
    case Publicada = 'publicada';
    case Cancelada = 'cancelada';
}
