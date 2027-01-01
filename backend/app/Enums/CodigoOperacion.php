<?php

namespace App\Enums;

/**
 * Esquema CodigoOperacion del contrato: operaciones no permitidas por el estado actual.
 * Se lanzan con OperacionNoPermitida, que responde 422 con el código.
 */
enum CodigoOperacion: string
{
    case TareaPublicada = 'tarea_publicada';
    case TareaCancelada = 'tarea_cancelada';
    case TareaNoBorrador = 'tarea_no_borrador';
    case TareaPasada = 'tarea_pasada';
    case TareaConParticipantes = 'tarea_con_participantes';
    case NoEsParticipante = 'no_es_participante';
    case YaEsParticipante = 'ya_es_participante';
    case MiembroDeBaja = 'miembro_de_baja';
    case ResponsableNoConfirmado = 'responsable_no_confirmado';
    case UsuarioYaDeBaja = 'usuario_ya_de_baja';
    case UsuarioActivo = 'usuario_activo';
    case CupoCompleto = 'cupo_completo';
    case CupoInferiorAConfirmados = 'cupo_inferior_a_confirmados';
    case CategoriaEnUso = 'categoria_en_uso';
    case TipoTareaEnUso = 'tipo_tarea_en_uso';
    case AccionSobreUnoMismo = 'accion_sobre_uno_mismo';
}
