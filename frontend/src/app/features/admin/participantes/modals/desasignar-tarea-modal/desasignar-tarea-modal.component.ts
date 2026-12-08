import { Component, EventEmitter, Input, Output } from '@angular/core';
import { Participante, calcularAntiguedad } from '../../../../../models/participante.model';
import { Tarea } from '../../../../../models/tarea.model';

@Component({
    selector: 'app-desasignar-tarea-modal',
    standalone: false,
    templateUrl: './desasignar-tarea-modal.component.html',
    styleUrl: './desasignar-tarea-modal.component.css',
})

export class DesasignarTareaModal {

    /*------------ DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ------------*/

        // Participante que se desea desvincular.
        @Input({ required: true }) participante!: Participante;

        // Tarea de la que se desea desvincular al participante.
        @Input({ required: true }) tarea!: Tarea;

        // Operación que se va a realizar sobre el participante.
        @Input({ required: true }) cometido!: 'desasignar' | 'sacar de lista';

    /*-------------------------------------------------------------------*/


    /*--------------------------- COMUNICACIÓN --------------------------*/

        // Evento para cerrar el modal.
        @Output() cerrarDesasignarTarea = new EventEmitter<void>();

        // Evento para comunicar la confirmación de la desvinculación.
        @Output() confirmarDesvinculacion = new EventEmitter<{
            participante: Participante;
            tarea: Tarea;
            motivo: string;
        }>();

    /*-------------------------------------------------------------------*/


    /*---------------------------- ANTIGÜEDAD ---------------------------*/

        // Devuelve los años completos de antigüedad del participante.
        get antiguedadParticipante(): number {
            return calcularAntiguedad(this.participante);
        }

    /*-------------------------------------------------------------------*/


    /*------------- ESTADO Y MOTIVO DE LA DESVINCULACIÓN ----------------*/

        // Indica si se ha confirmado la desvinculación.
        tareaDesasignada: boolean = false;

        // Guarda el motivo introducido para la desvinculación.
        motivoDesasignacion: string = '';

    /*-------------------------------------------------------------------*/


    /*--------------------- REQUISITOS DE LA TAREA ----------------------*/

        // Comprueba si la categoría del participante cumple el requisito de la tarea.
        get cumpleCategoria(): boolean {

            // La tarea admite a participantes de ambas categorías.
            if (this.tarea.requisito_categoria === 'Blusa/Neska') {
                return true;
            }

            return this.participante.categoria === this.tarea.requisito_categoria;
        }

        // Comprueba si el participante tiene la antigüedad mínima exigida.
        get cumpleAntiguedad(): boolean {
            return this.antiguedadParticipante >= this.tarea.antiguedad_min;
        }

        // Comprueba si el participante cumple ambos requisitos.
        get cumpleRequisitos(): boolean {
            return this.cumpleCategoria && this.cumpleAntiguedad;
        }

    /*-------------------------------------------------------------------*/


    /*---------------------- OCUPACIÓN DE LA TAREA ----------------------*/

        // Calcula cuántas plazas quedan disponibles.
        get plazasDisponibles(): number {
            return Math.max(0, this.tarea.plazasMaximas - this.tarea.plazasOcupadas);
        }

        // Calcula el porcentaje de plazas ocupadas, con un máximo del 100 %.
        get porcentajeOcupacion(): number {

            if (this.tarea.plazasMaximas <= 0) {
                return 0;
            }

            return Math.min(
                100,
                Math.round((this.tarea.plazasOcupadas / this.tarea.plazasMaximas) * 100)
            );
        }

    /*-------------------------------------------------------------------*/


    /*-------------- CONFIRMACIÓN DE LA DESVINCULACIÓN ------------------*/

        // Valida el motivo y marca la desvinculación como confirmada.
        desasignarTarea(): void {

            // El motivo es obligatorio si el participante no cumple los requisitos.
            if (!this.cumpleRequisitos && !this.motivoDesasignacion.trim()) {
                return;
            }

            this.tareaDesasignada = true;
        }

    /*-------------------------------------------------------------------*/

}
