import { Component, EventEmitter, Input, Output } from '@angular/core';

import { Participante } from '../../../../../models/participante.model';
import { Tarea } from '../../../../../models/tarea.model';

@Component({
    selector: 'app-mover-tarea-modal',
    standalone: false,
    templateUrl: './mover-tarea-modal.component.html',
    styleUrl: './mover-tarea-modal.component.css',
})
export class MoverTareaModal {


    /*------------ DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ------------*/

        // Participante que se desea mover de una tarea a otra.
        @Input({ required: true }) participante!: Participante;

        // Tarea de la que se desea desvincular al participante.
        @Input({ required: true }) tareaOrigen!: Tarea;

        // Lista completa de tareas recibidas desde el componente padre.
        @Input() tareas: Tarea[] = [];

        // IDs de las tareas a las que el participante ya está vinculado.
        // Se reciben desde el componente padre para evitar ofrecerlas como destino.
        @Input() idsTareasVinculadas: string[] = [];

    /*-------------------------------------------------------------------*/


    /*--------------------------- COMUNICACIÓN --------------------------*/

        // Evento para cerrar el modal.
        @Output() cerrarMoverTarea = new EventEmitter<void>();

        // Evento para comunicar la confirmación del movimiento.
        @Output() confirmarMovimiento = new EventEmitter<{
            participante: Participante;
            tareaOrigen: Tarea;
            tareaDestino: Tarea;
            motivo: string;
        }>();

    /*-------------------------------------------------------------------*/


    /*------------------------- SELECCIÓN DE TAREA ----------------------*/

        // Guarda la tarea que el administrador ha seleccionado como destino.
        tareaSeleccionada: Tarea | null = null;

        // Controla si el participante ya ha sido movido desde este modal.
        tareaMovida: boolean = false;

    /*-------------------------------------------------------------------*/


    /*------------------------- MOTIVO DEL MOVIMIENTO ------------------*/

        // Guarda el motivo introducido por el administrador.
        // Es obligatorio independientemente de si el participante cumple los requisitos.
        motivoMovimiento: string = '';

    /*-------------------------------------------------------------------*/


    /*------------------------- ANTIGÜEDAD ------------------------------*/

        // Calcula los años completos de antigüedad del participante.
        get antiguedadParticipante(): number {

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


    /*------------------------- TAREAS DE DESTINO -----------------------*/

        // Devuelve únicamente las tareas que pueden ofrecerse como destino.
        //
        // Se excluyen:
        // - La tarea de la que procede el participante.
        // - Las tareas a las que ya está vinculado.
        // - Las tareas cuyo estado no sea DISPONIBLE.

        get tareasDestino(): Tarea[] {

            return this.tareas.filter(tarea =>

                tarea.estado === 'DISPONIBLE' &&

                tarea.id !== this.tareaOrigen.id &&

                !this.idsTareasVinculadas.includes(tarea.id)

            );

        }

    /*-------------------------------------------------------------------*/


    /*------------------------- REQUISITOS ------------------------------*/

        // Comprueba si la categoría del participante cumple el requisito de una tarea.
        // Estos métodos se mantienen para mostrar los requisitos de la tarea de origen.

        cumpleCategoria(tarea: Tarea): boolean {

            // Si se permiten ambas categorías, no es necesario comprobar cuál tiene el participante.
            if (tarea.requisito_categoria === 'Blusa/Neska') {
                return true;
            }

            // En cualquier otro caso, la categoría debe coincidir exactamente.
            return this.participante.categoria === tarea.requisito_categoria;

        }


        // Comprueba si el participante tiene la antigüedad mínima exigida por una tarea.
        cumpleAntiguedad(tarea: Tarea): boolean {

            return this.antiguedadParticipante >= tarea.antiguedad_min;

        }

    /*-------------------------------------------------------------------*/


    /*------------------------- OCUPACIÓN -------------------------------*/

        // Calcula las plazas que todavía quedan disponibles en una tarea.
        // Se utiliza para mostrar la información de la tarea de origen.

        plazasDisponibles(tarea: Tarea): number {

            return Math.max(0, tarea.plazasMaximas - tarea.plazasOcupadas);

        }


        // Calcula el porcentaje de ocupación de una tarea.

        porcentajeOcupacion(tarea: Tarea): number {

            if (tarea.plazasMaximas <= 0) {
                return 0;
            }

            return Math.min(
                100,
                Math.round((tarea.plazasOcupadas / tarea.plazasMaximas) * 100)
            );

        }

    /*-------------------------------------------------------------------*/


    /*------------------------- SELECCIONAR TAREA -----------------------*/

        // Recibe la tarea seleccionada desde TarjetaAsignarTarea.
        seleccionarTarea(tarea: Tarea): void {

            // No permitimos cambiar la selección una vez confirmado el movimiento.
            if (this.tareaMovida) {
                return;
            }

            this.tareaSeleccionada = tarea;

            // Al cambiar de tarea, limpiamos el motivo anterior.
            // Así el administrador debe justificar también la nueva selección.
            this.motivoMovimiento = '';

        }

    /*-------------------------------------------------------------------*/


    /*------------------------- CONFIRMAR MOVIMIENTO --------------------*/

        // Comunica al componente padre que se desea mover al participante.
        moverTarea(): void {

            // Comprobamos que exista una tarea seleccionada.
            if (!this.tareaSeleccionada) {
                return;
            }

            // El motivo es obligatorio en todos los casos.
            if (!this.motivoMovimiento.trim()) {
                return;
            }

            // Evitamos emitir varias veces la confirmación.
            if (this.tareaMovida) {
                return;
            }

            // Comunicamos al componente padre los datos necesarios para realizar el movimiento.
            this.confirmarMovimiento.emit({

                participante: this.participante,

                tareaOrigen: this.tareaOrigen,

                tareaDestino: this.tareaSeleccionada,

                motivo: this.motivoMovimiento.trim()

            });

            // Indicamos que el movimiento se ha confirmado desde el modal.
            this.tareaMovida = true;

        }

    /*-------------------------------------------------------------------*/

}
