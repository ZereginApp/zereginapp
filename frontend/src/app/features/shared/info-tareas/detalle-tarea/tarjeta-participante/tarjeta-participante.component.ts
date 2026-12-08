import { Component, Input, Output, EventEmitter } from '@angular/core';
import { Participante } from '../../../../../models/participante.model';
import { Tarea } from '../../../../../models/tarea.model';

@Component({
  selector: 'app-tarjeta-participante',
  standalone: false,
  templateUrl: './tarjeta-participante.component.html',
  styleUrl: './tarjeta-participante.component.css',
})
export class TarjetaParticipante {

  /*------------ DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ------------*/

    // Indica qué tipo de tarjeta debe mostrarse.
    @Input() tipo: 'inscrito' | 'vacante' | 'espera' = 'inscrito';

    // Indica si se accede desde el modo usuario o administrador.
    @Input() modo: string = '';

    // Datos del participante. No se utiliza en las tarjetas de plazas vacantes.
    @Input() participante: Participante | null = null;
    @Input() participantes: Participante[] = [];

    // Datos de la tarea.
    @Input() tarea!: Tarea;
    @Input() tareas: Tarea[] = [];

    // Datos de las inscripciones
    @Input() inscripciones: [string, string, 'CONFIRMADO' | 'EN ESPERA'][] = [];

    // Datos específicos de cada tarjeta.
    @Input() numeroPlaza: number = 0;
    @Input() antiguedad: number = 0;
    @Input() responsableId: string | null | undefined = null;
    @Input() priorizado: boolean = false;
    @Input() indiceInscripcion: number = -1;

  /*----------------------------------------------------------------*/


 /*-------- INICIAR EL COMPONENTE CON SUS MODALES OCULTOS -------- */

   /* En este caso se trata del modal para desvincular una tarea. De 
      primeras estará oculto y sólo se mostrará si se pulsa el botón
      de desasignar una tarea o cancelar la lista de espera, en el modo
      admin.
   */   
   mostrarMoverTareaModal: boolean = false;
   mostrarDesasignarTareaModal: boolean = false;
   mostrarAsignarPersonaModal = false;

  /*----------------------------------------------------------------*/


  /*------------------------- COMUNICACIÓN -------------------------*/

    // Comunica que se quiere designar a este participante como responsable.
    @Output() designarResponsable = new EventEmitter<string>();

    // Comunica que se quiere desasignar a un participante.
    @Output() desasignar = new EventEmitter<void>();

    // Comunica que se quiere priorizar una inscripción de la lista de espera.
    @Output() priorizar = new EventEmitter<number>();

    // Comunica que se quiere cancelar una reserva.
    @Output() cancelarReserva = new EventEmitter<void>();

    // Comunica que se quiere asignar una plaza vacante.
    @Output() asignar = new EventEmitter<void>();

  /*----------------------------------------------------------------*/


  /*------------------- MÉTODOS DE LAS ACCIONES -------------------*/

    designar(): void {
      if (this.participante) {
        this.designarResponsable.emit(this.participante.id);
      }
    }

    desasignarParticipante(): void {
      this.desasignar.emit();
    }

    priorizarTurno(): void {
      this.priorizar.emit(this.indiceInscripcion);
    }

    cancelarReservaEspera(): void {
      this.cancelarReserva.emit();
    }

    asignarParticipante(): void {
      this.asignar.emit();
    }

  /*----------------------------------------------------------------*/

}
