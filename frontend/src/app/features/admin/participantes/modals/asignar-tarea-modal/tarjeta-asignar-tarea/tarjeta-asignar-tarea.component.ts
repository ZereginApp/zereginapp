import { Component, EventEmitter, Input, Output } from '@angular/core';
import { Participante } from '../../../../../../models/participante.model';
import { Tarea } from '../../../../../../models/tarea.model';

@Component({
    selector: 'app-tarjeta-asignar-tarea',
    standalone: false,
    templateUrl: './tarjeta-asignar-tarea.component.html',
    styleUrl: './tarjeta-asignar-tarea.component.css',
})

export class TarjetaAsignarTarea {


    /*---------- DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ---------- */

        // Recibe la tarea que se va a mostrar.
        @Input({ required: true }) tarea!: Tarea;

        // Recibe opcionalmente el participante al que se quiere asignar la tarea.
        // Si no se recibe ninguno, no se realizan comprobaciones individuales.
        @Input() participante: Participante | null = null;

        // Indica si esta tarea es la que está seleccionada actualmente.
        @Input() seleccionada: boolean = false;

        // Indica si la selección de tareas se ha bloqueado tras confirmar la operación.
        @Input() bloqueada: boolean = false;

        // Indica si el botón de seleccionar debe mostrarse o no.
        @Input() mostrarBotonSeleccionar: boolean = true;

    /*-------------------------------------------------------------------*/


    /*--------------------------- COMUNICACIÓN --------------------------*/

        // Comunica al componente padre que se ha pulsado el botón de selección.
        @Output() seleccionarTarea = new EventEmitter<Tarea>();

    /*-------------------------------------------------------------------*/


    /*------------------------- ANTIGÜEDAD ------------------------------*/

        // Calcula los años completos de antigüedad del participante.
        get antiguedadParticipante(): number {

            // Si no hay participante, no se calcula su antigüedad.
            if (!this.participante) {
                return 0;
            }

            const fechaAlta = new Date(this.participante.fechaAlta);
            const fechaActual = new Date();

            let antiguedad = fechaActual.getFullYear() - fechaAlta.getFullYear();

            const todaviaNoCumpleAniversario =
                fechaActual.getMonth() < fechaAlta.getMonth() ||
                (
                    fechaActual.getMonth() === fechaAlta.getMonth() &&
                    fechaActual.getDate() < fechaAlta.getDate()
                );

            if (todaviaNoCumpleAniversario) {
                antiguedad--;
            }

            return Math.max(0, antiguedad);

        }

    /*-------------------------------------------------------------------*/


    /*------------------------- REQUISITOS ------------------------------*/

        // Comprueba si la categoría del participante cumple el requisito de una tarea.
        get cumpleCategoria(): boolean {

            // Si no hay participante, no se realiza la comprobación.
            if (!this.participante) {
                return true;
            }

            // Si se permiten ambas categorías, no es necesario comprobar cuál tiene el participante.
            if (this.tarea.requisito_categoria === 'Blusa/Neska') {
                return true;
            }

            // En cualquier otro caso, la categoría debe coincidir exactamente.
            return this.participante.categoria === this.tarea.requisito_categoria;

        }


        // Comprueba si el participante tiene la antigüedad mínima exigida por la tarea.
        get cumpleAntiguedad(): boolean {

            // Si no hay participante, no se realiza la comprobación.
            if (!this.participante) {
                return true;
            }

            return this.antiguedadParticipante >= this.tarea.antiguedad_min;

        }


        // Comprueba si el participante cumple todos los requisitos de la tarea.
        get cumpleRequisitos(): boolean {

            // Sin participante no hay requisitos individuales que comprobar.
            if (!this.participante) {
                return true;
            }

            return this.cumpleCategoria && this.cumpleAntiguedad;

        }

    /*-------------------------------------------------------------------*/


    /*------------------------- OCUPACIÓN -------------------------------*/

        // Calcula las plazas que todavía quedan disponibles en la tarea.
        get plazasDisponibles(): number {

            return Math.max(0, this.tarea.plazasMaximas - this.tarea.plazasOcupadas);

        }


        // Calcula el porcentaje de ocupación de la tarea.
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

}
