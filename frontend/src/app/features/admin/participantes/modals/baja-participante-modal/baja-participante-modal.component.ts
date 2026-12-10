import { Component, Input } from '@angular/core';
import { Output, EventEmitter } from '@angular/core';
import { Participante } from '../../../../../models/participante.model';
import { Tarea } from '../../../../../models/tarea.model';

@Component({
  selector: 'app-baja-participante-modal',
  standalone: false,
  templateUrl: './baja-participante-modal.component.html',
  styleUrl: './baja-participante-modal.component.css',
})

export class BajaParticipanteModal {


  /*------------ DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ------------ */

    @Input() participante!:Participante;
    // Recibe la lista completa de tareas del componente padre.
    @Input() tareas: Tarea[] = [];

  /*-------------------------------------------------------------------*/


  /*--------------------------- COMUNICACIÓN --------------------------*/

    // Evento para cerrar el modal.  
    @Output() cerrarBajaParticipante = new EventEmitter<void>();  

    // Comunica al componente padre la asignación solicitada.
    @Output() darBajaParticipante = new EventEmitter<void>();

  /*-------------------------------------------------------------------*/


  /*------------------------ LÓGICA DE LA BAJA ----------------------- */

    // Motivo indicado por el administrador para dar de baja al participante.
    motivoBaja: string = '';

    // Indica si se ha confirmado visualmente la eliminación.
    bajaConfirmada: boolean = false;

    bajaParticipante(){

      //Lógica para eliminar participante 

      this.cerrarBajaParticipante.emit();
    }

    get puedeDarBajaParticipante(): boolean {
        return this.motivoBaja.trim().length > 0;
    }

  /*-------------------------------------------------------------------*/


  /*------------------ OBTENER LAS TAREAS AFECTADAS ------------------ */

    // Devuelve únicamente las tareas confirmadas del participante.
    // Son las tareas de las que quedará desvinculado al darlo de baja.
    get tareasConfirmadas(): Tarea[] {

        return this.tareas.filter(tarea => tarea.estado === 'CONFIRMADA');

    }

    // Devuelve únicamente las tareas confirmadas del participante.
    // Son las tareas de las que quedará desvinculado al darlo de baja.
    get tareasEspera(): Tarea[] {

        return this.tareas.filter(tarea => tarea.estado === 'ESPERA');

    }

  /*-------------------------------------------------------------------*/
  
}
