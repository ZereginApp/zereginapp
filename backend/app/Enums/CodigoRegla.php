<?php

namespace App\Enums;

/**
 * Esquema CodigoRegla del contrato: el motivo concreto por el que no se cumple una regla. Va
 * dentro de una Regla, en los motivos de un rechazo o en los avisos de AvisosPendientes.
 */
enum CodigoRegla: string
{
    case TareaNoPublicada = 'tarea_no_publicada';
    case FueraDePlazo = 'fuera_de_plazo';
    case AntiguedadInsuficiente = 'antiguedad_insuficiente';
    case CategoriaNoPermitida = 'categoria_no_permitida';
    case SinPlazas = 'sin_plazas';
    case Solapamiento = 'solapamiento';
    case YaInscrito = 'ya_inscrito';
    case FueraDePlazoCancelacion = 'fuera_de_plazo_cancelacion';
    case NoInscrito = 'no_inscrito';
    case UsuarioDeBaja = 'usuario_de_baja';
    case InscritosSinRequisitos = 'inscritos_sin_requisitos';

    /**
     * Si un administrador puede saltarse la regla con confirmar: true. Se enumeran las que sí, para
     * que un código nuevo no se pueda saltar por olvido. Nunca el cupo, que el miembro ya esté
     * inscrito ni que esté de baja.
     */
    public function esConfirmable(): bool
    {
        return match ($this) {
            self::TareaNoPublicada,
            self::FueraDePlazo,
            self::AntiguedadInsuficiente,
            self::CategoriaNoPermitida,
            self::Solapamiento,
            self::InscritosSinRequisitos => true,
            default => false,
        };
    }
}
