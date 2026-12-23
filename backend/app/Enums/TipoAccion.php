<?php

namespace App\Enums;

/**
 * Esquema TipoAccion del contrato: los tipos de acción del historial (RF09.1). Son los mismos
 * valores que admite la restricción CHECK de historial_acciones en MySQL: un tipo nuevo necesita
 * también una migración que la amplíe.
 */
enum TipoAccion: string
{
    case Anadir = 'anadir';
    case Mover = 'mover';
    case Baja = 'baja';
    case CancelarTarea = 'cancelar_tarea';
    case BajaMiembro = 'baja_miembro';
    case ReactivarMiembro = 'reactivar_miembro';
}
