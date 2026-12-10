import { Component, Input } from '@angular/core';
import { Participante} from '../../../../../models/participante.model';
import { Tarea } from '../../../../../models/tarea.model';

@Component({
  selector: 'app-tarjeta-asignar-miembro',
  standalone: false,
  templateUrl: './tarjeta-asignar-miembro.component.html',
  styleUrl: './tarjeta-asignar-miembro.component.css',
})

export class TarjetaAsignarMiembro {

  /*---------- DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ---------- */

    // Datos de la persona participante a asignar
    @Input() participante!: Participante;

    // Lista de tareas disponibles
    @Input() tareas: Tarea[] = [];

  /*----------------------------------------------------------------*/ 

  /*-------- INICIAR EL COMPONENTE CON SUS MODALES OCULTOS -------- */

    /* En este caso se trata del modal para asignar una tarea a un participante
      y el modal de restablecer la contraseña del participante. De primeras 
      estarán ocultos y sólo se mostrarán si se pulsa el botón de asignar 
      tarea o el de restablecer contraseña, en el modo admin.
    */   
    mostrarAsignarTareaModal: boolean = false;

  /*----------------------------------------------------------------*/

}
