import { Component, EventEmitter, Input, Output } from '@angular/core';
import {Participante, calcularAntiguedad} from '../../../../../../models/participante.model';

import { Tarea } from '../../../../../../models/tarea.model';
import { CalendarioService } from '../../../../../../services/calendario/calendario.service';

type EstadoInscripcion = 'CONFIRMADO' | 'EN ESPERA';
type Inscripcion = [string, string, EstadoInscripcion];

@Component({
    selector: 'app-asignar-persona-modal',
    standalone: false,
    templateUrl: './asignar-persona-modal.component.html',
    styleUrl: './asignar-persona-modal.component.css',
})
export class AsignarPersonaModal {


    /*------------ DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ------------*/

        // Recibe la tarea a la que se quiere asignar una persona.
        @Input() tarea!: Tarea;

        // Recibe la lista completa de participantes.
        @Input() participantes: Participante[] = [];

        // Recibe las inscripciones existentes.
        @Input() inscripciones: Inscripcion[] = [];

    /*-------------------------------------------------------------------*/


    /*--------------------------- COMUNICACIÓN --------------------------*/

        // Evento para cerrar el modal.
        @Output() cerrarAsignarPersona = new EventEmitter<void>();

        // Comunica al componente padre la asignación solicitada.
        @Output() confirmarAsignacion = new EventEmitter<{
            participante: Participante;
            tarea: Tarea;
            motivo: string;
        }>();

    /*-------------------------------------------------------------------*/


    /*------------------------- CALENDARIO ------------------------------*/

        // Servicio que proporciona la fecha de referencia de la aplicación.
        constructor(private calendarioService: CalendarioService) {}

        // Fecha actual utilizada en los cálculos.
        get fechaActual(): Date {
            return this.calendarioService.fechaActual;
        }

        // Función compartida para calcular la antigüedad.
        calcularAntiguedad = calcularAntiguedad;

    /*-------------------------------------------------------------------*/


    /*------------------------- SELECCIÓN DE PERSONA --------------------*/

        // Guarda el participante seleccionado por el administrador.
        participanteSeleccionado: Participante | null = null;

        // Indica si la asignación ya se ha realizado.
        asignacionRealizada = false;

        seleccionarParticipante(participante: Participante): void {

            // No permite cambiar la selección después de confirmar.
            if (this.asignacionRealizada) {
                return;
            }

            this.participanteSeleccionado = participante;
            this.motivoAsignacion = '';

        }

    /*-------------------------------------------------------------------*/


    /*------------------------- MOTIVO DE ASIGNACIÓN --------------------*/

        // Guarda el motivo introducido por el administrador.
        motivoAsignacion: string = '';

    /*-------------------------------------------------------------------*/


    /*------------------------- PARTICIPANTES DISPONIBLES ---------------*/

        // Devuelve los participantes que todavía no están inscritos en esta tarea.
        get participantesDisponibles(): Participante[] {

            const participantesInscritos = this.inscripciones
                .filter(inscripcion => inscripcion[1] === this.tarea.id)
                .map(inscripcion => inscripcion[0]);

            return this.participantes.filter(
                participante => !participantesInscritos.includes(participante.id)
            );

        }

    /*-------------------------------------------------------------------*/


    /*------------------------- PLAZAS DE LA TAREA ----------------------*/

        // Calcula el número de personas con inscripción confirmada.
        get numeroConfirmados(): number {

            return this.inscripciones.filter(
                inscripcion =>
                    inscripcion[1] === this.tarea.id &&
                    inscripcion[2] === 'CONFIRMADO'
            ).length;

        }


        // Calcula las plazas que todavía quedan disponibles.
        get plazasDisponibles(): number {

            return Math.max(
                0,
                this.tarea.plazasMaximas - this.numeroConfirmados
            );

        }

    /*-------------------------------------------------------------------*/


    /*------------------------- COMPROBACIÓN DE REQUISITOS ---------------*/

        // Comprueba si el participante cumple el requisito de categoría.
        cumpleCategoria(participante: Participante): boolean {

            const categoriaRequerida = this.tarea.requisito_categoria;

            // Si no hay requisito de categoría, cualquiera es válida.
            if (!categoriaRequerida) {
                return true;
            }

            // Blusa/Neska admite participantes de ambas categorías.
            if (categoriaRequerida === 'Blusa/Neska') {
                return true;
            }

            return participante.categoria === categoriaRequerida;

        }

        // Comprueba si cumple la antigüedad mínima.
        cumpleAntiguedad(participante: Participante): boolean {

            if (!this.tarea.antiguedad_min) {
                return true;
            }

            const antiguedad = calcularAntiguedad(
                participante,
                this.fechaActual
            );

            return antiguedad >= this.tarea.antiguedad_min;

        }

        // Comprueba si cumple todos los requisitos.
        cumpleRequisitos(participante: Participante): boolean {

            return this.cumpleCategoria(participante) &&
                this.cumpleAntiguedad(participante);

        }

        // Devuelve el motivo por el que no cumple los requisitos.
        motivoNoCumpleRequisitos(participante: Participante): string {

            const motivos: string[] = [];

            if (!this.cumpleCategoria(participante)) {
                motivos.push('No pertenece a la categoría requerida');
            }

            if (!this.cumpleAntiguedad(participante)) {
                motivos.push('No cumple la antigüedad mínima');
            }

            return motivos.join(' y ');

        }

    /*-------------------------------------------------------------------*/


    /*------------------------- CONFIRMAR ASIGNACIÓN --------------------*/

        // Comprueba si se puede confirmar la asignación.
        get puedeAsignar(): boolean {

            return !!this.participanteSeleccionado &&
                !!this.motivoAsignacion.trim() &&
                !this.asignacionRealizada;

        }

        // Envía la asignación al componente padre.
        asignarParticipante(): void {

            // Impide confirmar si falta la persona o el motivo.
            if (!this.puedeAsignar || !this.participanteSeleccionado) {
                return;
            }

            this.confirmarAsignacion.emit({
                participante: this.participanteSeleccionado,
                tarea: this.tarea,
                motivo: this.motivoAsignacion.trim()
            });

            // Cambia el estado después de emitir una asignación válida.
            this.asignacionRealizada = true;

        }

    /*-------------------------------------------------------------------*/

}
