import { Component, Input } from '@angular/core';
import { Router } from '@angular/router';
import { Participante } from '../../../../../models/participante.model';
import { Tarea } from '../../../../../models/tarea.model';
import { CalendarioService } from '../../../../../services/calendario/calendario.service';

    /*---------------------- TIPOS DE INSCRIPCIÓN ---------------------- */

    // Estados posibles de la inscripción de un participante en una tarea.
    type EstadoInscripcion = 'CONFIRMADO' | 'EN ESPERA';

    // Cada inscripción contiene: [idParticipante, idTarea, estado].
    type Inscripcion = [string, string, EstadoInscripcion];

    /*------------------------------------------------------------------*/

@Component({
  selector: 'app-tarjeta-tarea',
  standalone: false,
  templateUrl: './tarjeta-tarea.component.html',
  styleUrl: './tarjeta-tarea.component.css'
})

export class TarjetaTarea {

  constructor(private router: Router,private calendarioService: CalendarioService) {}    

  /*------------ DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ------------*/

    // Recibir todos los datos de la tarea mediante el modelo.
    @Input() tarea!: Tarea;

    //Recibir los datos de un participante
    @Input() participante: Participante | null = null;

    //Recibir la lista de tareas y la de inscripciones
    @Input() tareas: Tarea[] = [];
    @Input() inscripciones: Inscripcion[]=[];

  /*-------------------------------------------------------------------*/


  /*---------- INICIAR EL COMPONENTE CON SUS MODALES OCULTOS --------- */

    /* En este caso se trata del modal para desvincular una tarea. De 
        primeras estará oculto y sólo se mostrará si se pulsa el botón
        de desasignar una tarea o cancelar la lista de espera, en el modo
        admin.
    */   
    mostrarMoverTareaModal: boolean = false;
    mostrarDesasignarTareaModal: boolean = false;

  /*----------------------------------------------------------------*/


  /*--- LÓGICA DEL CONTENIDO DIFERENCIADO ENTRE USUARIO Y ADMIN --- */

    /* Detectar automáticamente si estamos en modo usuario o administrador
        Para mostrar un contenido u otro. En este caso el contenido que cambia
        son los botones, que serán para Ver detalle de una tarea en el modo usuario
        y para desasignar una tarea o cancelar una lista de espera, así como priorizar 
        al participante en una tarea donde está en espera en el modo admin.
    */   

    get modo(): 'usuario' | 'admin' {

        const segmento = this.router.url.split(/[?#]/)[0].split('/')[1];

        return segmento === 'admin' ? 'admin' : 'usuario';
        
    }

  /*----------------------------------------------------------------*/    


  /*-------------- LÓGICA DEL BOTÓN DE PRIORIZAR TURNO ------------- */

    /* Controla, de todas las tareas en las que la persona usuaria
       esté en lista de espera, en cuales se ha pulsado el botón de
       priorizar turno.
    */
      turnoPriorizado: boolean[] = [false];

      // Método para asignar una tarea concreta
      priorizarTurno(indice: number): void {
         this.turnoPriorizado[indice] = true;
      }

  /*----------------------------------------------------------------*/  


  /*--------------- LÓGICA DEL PLAZO DE INSCRIPCIÓN --------------- */

    // Obtener la fecha y hora actuales, pero del calendario.service, 
    // donde he falseado la fecha para que sea el 1 de Agosto para poder
    // comprobar que si la tarea o su plazo de inscripción ya pasaron, no
    // deja anotarse.
      get fechaActual(): Date {
         return this.calendarioService.fechaActual;
      }

  /*----------------------------------------------------------------*/


  /*---------------- LÓGICA DEL BOTÓN VER DETALLE ----------------- */

    verDetalle(): void {
        this.router.navigate(
            ['/usuario/tareas', this.tarea.id],
            {
                state: { tarea: this.tarea }
            }
        );
    }
    
  /*----------------------------------------------------------------*/

}