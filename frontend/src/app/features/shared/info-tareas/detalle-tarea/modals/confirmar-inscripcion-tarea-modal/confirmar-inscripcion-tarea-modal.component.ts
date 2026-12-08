import { Component, Input } from '@angular/core';
import { Output, EventEmitter } from '@angular/core';
import { Tarea } from '../../../../../../models/tarea.model';

@Component({
  selector: 'app-confirmar-inscripcion-tarea',
  standalone: false,
  templateUrl: './confirmar-inscripcion-tarea-modal.component.html',
  styleUrl: './confirmar-inscripcion-tarea-modal.component.css',
})

export class ConfirmarInscripcionTareaModal {
  
  
  /*------------ DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ------------*/

    @Input() tarea!: Tarea;
    @Output() cerrarConfirmarInscripcion = new EventEmitter<void>();

  /*-------------------------------------------------------------------*/


  /*------------- LÓGICA DEL BOTÓN DE ANOTARSE A LA TAREA ------------ */

    /* Botones para anotarse en una tarea que esté DISPONIBLE o en 
       su lista de espera si está COMPLETA */

      anotado: boolean = false;

      // Método para asignar una tarea concreta
      anotarseTarea(): void {
          this.anotado = true;
      }

          // Método para asignar una tarea concreta
      anotarseListaEspera(): void {
          this.anotado = true;
      }

    /*Falta la lógica para actualizar las inscripciones en la base
      de datos*/

  /*-------------------------------------------------------------------*/


  /*---------- LÓGICA DEL BOTÓN DE DESANOTARSE DE LA TAREA ----------- */

    /* Botones para desanotarse de una tarea que esté CONFIRMADA o 
       de su lista de espera si está en ESPERA */

    desanotado: boolean = false;

    desanotarseTarea(): void {
        this.anotado = true;
    }

    desanotarseListaEspera(): void {
        this.anotado = true;
    }

    /*Falta la lógica para actualizar las inscripciones en la base
      de datos*/

  /*-------------------------------------------------------------------*/


  /*--------------- LÓGICA DEL BOTÓN DE LISTA DE ESPERA -------------- */

    /* Controla, de todas las tareas en las que la persona usuaria
       esté en lista de espera, en cuales se ha pulsado el botón de
       priorizar turno. */

    anotadoEspera: boolean = false;

    // Método para asignar una tarea concreta
    anotarseEsperaTarea(): void {
        this.anotadoEspera = true;
    }

  /*-------------------------------------------------------------------*/

}
