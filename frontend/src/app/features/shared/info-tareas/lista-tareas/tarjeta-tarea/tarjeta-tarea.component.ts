import { Component, Input } from '@angular/core';
import { Router } from '@angular/router';
import { Tarea } from '../../../../../models/tarea.model';
import { CalendarioService } from '../../../../../services/calendario/calendario.service';


@Component({
  selector: 'app-tarjeta-tarea',
  standalone: false,
  templateUrl: './tarjeta-tarea.component.html',
  styleUrl: './tarjeta-tarea.component.css'
})
export class TarjetaTarea {

   // Recibir todos los datos de la tarea mediante el modelo.
   @Input() tarea!: Tarea;

  /* Inyectamos Router para conocer la ruta actual de la aplicación
     y de ahí extraer si la tarjeta se encuentra en un componente del
     modo usuario o del modo admin
  */  
  constructor(
      private router: Router,
      private calendarioService: CalendarioService
   ) {}    

  /*-------- INICIAR EL COMPONENTE CON SUS MODALES OCULTOS -------- */
  /* En este caso se trata del modal para desvincular una tarea. De 
     primeras estará oculto y sólo se mostrará si se pulsa el botón
     de desasignar una tarea o cancelar la lista de espera, en el modo
     admin.
  */   
  mostrarDesvincularModal: boolean = false;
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