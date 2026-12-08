import { Component, EventEmitter, Input, Output } from '@angular/core';
import { Participante } from '../../../../../../models/participante.model';
import { Tarea } from '../../../../../../models/tarea.model';

type EstadoInscripcion = 'CONFIRMADO' | 'EN ESPERA';
type Inscripcion = [string, string, EstadoInscripcion];

export type AccionTarea = 'CANCELAR' | 'REACTIVAR' | 'ELIMINAR';

@Component({
    selector: 'app-cancelar-reactivar-tarea-modal',
    standalone: false,
    templateUrl: './cancelar-reactivar-tarea-modal.component.html',
    styleUrl: './cancelar-reactivar-tarea-modal.component.css',
})

export class CancelarReactivarTareaModal {

    /*------------ DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ------------*/

        @Input() tarea!: Tarea;
        @Input() participantes: Participante[] = [];
        @Input() inscripciones: Inscripcion[] = [];

        // Acción que se desea simular: cancelar, reactivar o eliminar.
        @Input() accion: AccionTarea = 'CANCELAR';

        @Output() cerrarCancelarReactivarModal = new EventEmitter<void>();

    /*-------------------------------------------------------------------*/


    /*------------------------ ESTADO DEL MODAL -------------------------*/

        motivo = '';
        accionRealizada = false;

    /*-------------------------------------------------------------------*/


    /*-------------------- PARTICIPANTES AFECTADOS ----------------------*/

        // Obtiene las inscripciones de la tarea y busca sus participantes.
        // Se incluyen tanto las inscripciones confirmadas como las que están en espera.

        get participantesAfectados(): {
        participante: Participante;
        estado: EstadoInscripcion;
        }[] {

            if (!this.tarea) {
                return [];
            }

            return this.inscripciones
                .filter(inscripcion => inscripcion[1] === this.tarea.id)
                .map(inscripcion => {

                    const participante = this.participantes.find(
                        persona => persona.id === inscripcion[0]
                    );

                    if (!participante) {
                        return null;
                    }

                    return {
                        participante,
                        estado: inscripcion[2],
                    };
                })
                .filter(
                    (resultado): resultado is {
                        participante: Participante;
                        estado: EstadoInscripcion;
                    } => resultado !== null
                );
        }

    /*-------------------------------------------------------------------*/


    /*------------------------ COMPROBACIONES ---------------------------*/

        // Comprueba si la acción seleccionada corresponde al estado actual de la tarea.

        get accionDisponible(): boolean {

            if (!this.tarea) {
                return false;
            }

            switch (this.accion) {

                case 'CANCELAR':
                    return this.tarea.estado !== 'CANCELADA'
                        && this.tarea.estado !== 'FINALIZADA';

                case 'REACTIVAR':
                    return this.tarea.estado === 'CANCELADA';

                case 'ELIMINAR':
                    return this.participantesAfectados.length === 0;

                default:
                    return false;
            }
        }

        // El motivo es obligatorio únicamente para cancelar la tarea.
        get puedeConfirmar(): boolean {

            if (this.accionRealizada || !this.accionDisponible) {
                return false;
            }

            if (this.accion === 'CANCELAR') {
                return this.motivo.trim().length > 0;
            }

            return true;
        }

    /*-------------------------------------------------------------------*/


    /*----------------------- TEXTOS DEL MODAL --------------------------*/

        get tituloModal(): string {

            switch (this.accion) {
                case 'CANCELAR':
                    return 'Cancelar tarea';

                case 'REACTIVAR':
                    return 'Reactivar tarea';

                case 'ELIMINAR':
                    return 'Eliminar tarea';

                default:
                    return 'Gestionar tarea';
            }
        }

        get descripcionModal(): string {

            switch (this.accion) {
                case 'CANCELAR':
                    return 'Revisa las personas inscritas antes de confirmar la cancelación de esta tarea.';

                case 'REACTIVAR':
                    return 'Confirma si deseas reactivar esta tarea y volver a dejarla disponible.';

                case 'ELIMINAR':
                    return 'Confirma si deseas eliminar esta tarea. Esta acción solo está disponible cuando no hay personas inscritas.';

                default:
                    return '';
            }
        }

        get textoBoton(): string {

            if (this.accionRealizada) {
                switch (this.accion) {
                    case 'CANCELAR':
                        return 'Tarea cancelada correctamente';

                    case 'REACTIVAR':
                        return 'Tarea reactivada correctamente';

                    case 'ELIMINAR':
                        return 'Tarea eliminada correctamente';
                }
            }

            switch (this.accion) {
                case 'CANCELAR':
                    return 'Confirmar cancelación';

                case 'REACTIVAR':
                    return 'Confirmar reactivación';

                case 'ELIMINAR':
                    return 'Confirmar eliminación';

                default:
                    return 'Confirmar';
            }
        }

    /*-------------------------------------------------------------------*/


    /*--------------------------- IMÁGENES ------------------------------*/

    obtenerRutaAvatar(participante: Participante): string {
        return `/avatars/${participante.avatar || 1}.JPG`;
    }

    /*-------------------------------------------------------------------*/


    /*------------------- SIMULACIÓN DE LA ACCIÓN ----------------------*/

        confirmarAccion(): void {

            if (!this.puedeConfirmar) {
                return;
            }

            // Solo se muestra la confirmación.
            // No se modifica la tarea, las inscripciones ni los participantes.

            this.accionRealizada = true;
        }

    /*-------------------------------------------------------------------*/


    /*------------------------- CERRAR MODAL ----------------------------*/

        cerrarModal(): void {

            this.cerrarCancelarReactivarModal.emit();
        }

    /*-------------------------------------------------------------------*/
    
}