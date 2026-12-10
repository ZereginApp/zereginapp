import { Component, EventEmitter, Input, Output } from '@angular/core';

import { Participante, calcularAntiguedad} from '../../../../../../../models/participante.model';

import { Tarea } from '../../../../../../../models/tarea.model';
import { CalendarioService } from '../../../../../../../services/calendario/calendario.service';

@Component({
    selector: 'app-tarjeta-asignar-persona',
    standalone: false,
    templateUrl: './tarjeta-asignar-persona.component.html',
    styleUrl: './tarjeta-asignar-persona.component.css',
})

export class TarjetaAsignarPersona {

     constructor(private calendarioService: CalendarioService) {}

    /*------------ DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ------------*/

        // Recibe el participante que se va a mostrar.
        @Input({ required: true }) participante!: Participante;

        // Recibe la tarea cuyos requisitos se van a comprobar.
        @Input({ required: true }) tarea!: Tarea;

        // Indica si este participante es el seleccionado actualmente.
        @Input() seleccionada: boolean = false;

        // Permite bloquear la selección cuando sea necesario.
        @Input() bloqueada: boolean = false;

    /*-------------------------------------------------------------------*/


    /*--------------------------- COMUNICACIÓN --------------------------*/

        // Comunica al componente padre que se ha seleccionado un participante.
        @Output() seleccionarParticipante = new EventEmitter<Participante>();

    /*-------------------------------------------------------------------*/


    /*------------------------- ANTIGÜEDAD ------------------------------*/

        // Calcula los años completos de antigüedad del participante.
        get antiguedadParticipante(): number {

            return calcularAntiguedad(
                this.participante,
                this.calendarioService.fechaActual
            );

        }

    /*-------------------------------------------------------------------*/


    /*------------------------- REQUISITOS ------------------------------*/

        // Comprueba si el participante cumple el requisito de categoría.
        get cumpleCategoria(): boolean {

            const categoriaRequerida = this.tarea.requisito_categoria;

            // Si no hay requisito de categoría, cualquiera es válida.
            if (!categoriaRequerida) {
                return true;
            }

            // Si se permiten ambas categorías, no hay restricción.
            if (categoriaRequerida === 'Blusa/Neska') {
                return true;
            }

            return this.participante.categoria === categoriaRequerida;

        }

        // Comprueba si el participante cumple la antigüedad mínima.
        get cumpleAntiguedad(): boolean {

            if (!this.tarea.antiguedad_min) {
                return true;
            }

            return this.antiguedadParticipante >= this.tarea.antiguedad_min;

        }


        // Comprueba si cumple todos los requisitos.
        get cumpleRequisitos(): boolean {

            return this.cumpleCategoria && this.cumpleAntiguedad;

        }

    /*-------------------------------------------------------------------*/

}
