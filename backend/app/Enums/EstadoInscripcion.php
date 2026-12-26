<?php

namespace App\Enums;

/**
 * Esquema EstadoInscripcion del contrato. Son los mismos valores que admite la restricción CHECK
 * de inscripciones en MySQL: un estado nuevo necesita también una migración que la amplíe.
 */
enum EstadoInscripcion: string
{
    case Confirmada = 'confirmada';
    case EnEspera = 'en_espera';
    case Cancelada = 'cancelada';
}
