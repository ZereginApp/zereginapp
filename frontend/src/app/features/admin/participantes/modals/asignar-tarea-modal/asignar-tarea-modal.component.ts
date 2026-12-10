import { Component, Input, Output, EventEmitter } from '@angular/core';
import { CalendarioService } from '../../../../../services/calendario/calendario.service';
import { Participante } from '../../../../../models/participante.model';
import { Tarea } from '../../../../../models/tarea.model';

@Component({
    selector: 'app-asignar-tarea-modal',
    standalone: false,
    styleUrl: './asignar-tarea-modal.component.css',
    templateUrl: './asignar-tarea-modal.component.html',
})

export class AsignarTareaModal {

    constructor(public calendario: CalendarioService) {}

    /*------------ DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ------------ */

        // Recibe el participante al que se le quiere asignar una tarea.
        @Input({ required: true }) participante!: Participante;

        // Recibe la lista completa de tareas del componente padre.
        @Input() tareas: Tarea[] = [];

    /*-------------------------------------------------------------------*/


    /*--------------------------- COMUNICACIÓN --------------------------*/

        // Evento para cerrar el modal.
        @Output() cerrarAsignarTarea = new EventEmitter<void>();

        // Comunica al componente padre la asignación solicitada.
        @Output() confirmarAsignacion = new EventEmitter<{
            participante: Participante;
            tarea: Tarea;
            motivo: string;
        }>();

    /*-------------------------------------------------------------------*/


    /*------------------------- SELECCIÓN DE TAREA ----------------------*/

        // Guarda la tarea seleccionada por el administrador.
        tareaSeleccionada: Tarea | null = null;

        // Controla si la asignación ya se ha confirmado.
        tareaAsignada: boolean = false;

    /*-------------------------------------------------------------------*/


    /*------------------------- MOTIVO DE ASIGNACIÓN --------------------*/

        // Guarda el motivo introducido por el administrador.
        motivoAsignacion: string = '';

    /*-------------------------------------------------------------------*/


    /*------------------------- TAREAS DISPONIBLES ----------------------*/

        // Devuelve únicamente las tareas cuyo estado es DISPONIBLE.
        get tareasDisponibles(): Tarea[] {

            return this.tareas.filter(tarea =>
                tarea.estado === 'DISPONIBLE'
            );

        }


        // Devuelve el número de tareas disponibles.
        get numeroTareasDisponibles(): number {

            return this.tareasDisponibles.length;

        }

    /*-------------------------------------------------------------------*/


    /*------------------------- SELECCIONAR TAREA -----------------------*/

        // Guarda la tarea seleccionada por el administrador.
        seleccionarTarea(tarea: Tarea): void {

            // No permitimos cambiar la selección una vez confirmada la asignación.
            if (this.tareaAsignada) {
                return;
            }

            // Guardamos la tarea seleccionada.
            this.tareaSeleccionada = tarea;

            // Limpiamos el motivo anterior al cambiar de tarea.
            // Así el administrador debe justificar también la nueva selección.
            this.motivoAsignacion = '';

        }

    /*-------------------------------------------------------------------*/


    /*------------------------- CONFIRMAR ASIGNACIÓN --------------------*/

        // Comprueba si se puede confirmar la asignación.
        get puedeAsignar(): boolean {

            return !!this.tareaSeleccionada &&
                !!this.motivoAsignacion.trim() &&
                !this.tareaAsignada;

        }


        // Envía la asignación al componente padre.
        asignarTarea(): void {

            // Comprobamos que exista una tarea seleccionada y un motivo.
            if (!this.puedeAsignar || !this.tareaSeleccionada) {
                return;
            }

            // Emitimos los datos necesarios para realizar la asignación.
            this.confirmarAsignacion.emit({

                participante: this.participante,

                tarea: this.tareaSeleccionada,

                motivo: this.motivoAsignacion.trim()

            });

            // Indicamos que la asignación se ha confirmado desde el modal.
            this.tareaAsignada = true;

        }

    /*-------------------------------------------------------------------*/

}