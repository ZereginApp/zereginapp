
/** Tipos de acciones administrativas registradas en el historial de cambios. */
export type TipoAccionHistorial =
    | 'anadir'
    | 'mover'
    | 'baja'
    | 'cancelar_tarea'
    | 'baja_miembro';

/** Representa una intervención administrativa registrada en el historial de cambios. */
export interface AccionHistorial {

    // Identificador único del registro
    id: string;

    // Identificador del administrador que realizó la acción.
    administradorId: string;

    // Tipo de intervención administrativa.
    tipoAccion: TipoAccionHistorial;

    // Identificadores de los participantes afectados.
    participantesAfectadosIds: string[];

    // Tarea relacionada con la intervención.
    tareaId: string | null;

    // Tarea de destino, exclusivamente para movimientos.
    tareaDestinoId: string | null;

    // Tareas de las que se desvincula al miembro al darle de baja.
    tareasAfectadasIds: string[];

    // Justificación de la intervención.
    motivo: string;

    // Fecha y hora exactas de registro.
    fechaHora: Date;
    
}
