import { Component, Input } from '@angular/core';
import { Participante } from '../../../../../models/participante.model';
import { Tarea } from '../../../../../models/tarea.model';
import { AccionHistorial } from '../../../../../models/accion-historial.model';

@Component({
    selector: 'tr[appFilaTablaHistorial]',
    standalone: false,
    templateUrl: './fila-tabla-historial.component.html',
    styleUrl: './fila-tabla-historial.component.css',
})

export class FilaTablaHistorial {

  /*------------ DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ------------*/

    @Input() accion!: AccionHistorial;

    @Input() participantes: Participante[] = [];

    @Input() tareas: Tarea[] = [];

  /*-------------------------------------------------------------------*/


  /*---------------------- OBTENER ADMINISTRADOR ----------------------*/

    obtenerAdministrador(): Participante | undefined {

        return this.participantes.find(
            participante => participante.id === this.accion.administradorId
        );

    }

  /*-------------------------------------------------------------------*/


  /*----------------- OBTENER PARTICIPANTES AFECTADOS -----------------*/

    obtenerParticipantesAfectados(): Participante[] {

        return this.accion.participantesAfectadosIds

            .map(id =>
                this.participantes.find(participante => participante.id === id)
            )

            .filter(
                (participante): participante is Participante =>
                    participante !== undefined
            );

    }

  /*-------------------------------------------------------------------*/


  /*-------------------------- OBTENER TAREA --------------------------*/

    obtenerTarea(id: string | null): Tarea | undefined {

        if (id === null) {
            return undefined;
        }

        return this.tareas.find(tarea => tarea.id === id);

    }

  /*-------------------------------------------------------------------*/

  
  /*-------------------- OBTENER TAREAS AFECTADAS ---------------------*/

    obtenerTareasAfectadas(): Tarea[] {

        return this.accion.tareasAfectadasIds

            .map(id =>
                this.tareas.find(tarea => tarea.id === id)
            )

            .filter(
                (tarea): tarea is Tarea =>
                    tarea !== undefined
            );

    }

  /*-------------------------------------------------------------------*/


  /*----------------- TEXTO DESCRIPTIVO DE LA ACCIÓN ------------------*/

    obtenerTextoAccion(): string {

        switch (this.accion.tipoAccion) {

            case 'anadir':
                return 'Alta de inscripción';

            case 'mover':
                return 'Movimiento de inscripción';

            case 'baja':
                return 'Baja de inscripción';

            case 'cancelar_tarea':
                return 'Cancelación de tarea';

            case 'baja_miembro':
                return 'Baja de miembro';

            default:
                return 'Acción desconocida';

        }

    }

  /*-------------------------------------------------------------------*/


  /*----------------- CLASE CSS SEGÚN TIPO DE ACCIÓN ------------------*/

    obtenerClaseAccion(): string {

        switch (this.accion.tipoAccion) {

            case 'anadir':
                return 'etiqueta-verde';

            case 'mover':
                return 'etiqueta-azul';

            case 'baja':
                return 'etiqueta-naranja';

            case 'cancelar_tarea':
                return 'etiqueta-roja';

            case 'baja_miembro':
                return 'etiqueta-gris';

            default:
                return 'etiqueta-gris';

        }

    }

  /*-------------------------------------------------------------------*/


  /*--------------------- FORMATEAR FECHA Y HORA ---------------------*/

    obtenerFecha(): string {

        return new Intl.DateTimeFormat('es-ES', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric'
        }).format(new Date(this.accion.fechaHora));

    }


    obtenerHora(): string {

        return new Intl.DateTimeFormat('es-ES', {
            hour: '2-digit',
            minute: '2-digit',
            hour12: false
        }).format(new Date(this.accion.fechaHora));

    }

  /*-------------------------------------------------------------------*/

}
