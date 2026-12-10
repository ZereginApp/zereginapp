import { Component, Input } from '@angular/core';
import { Tarea } from '../../../../models/tarea.model';

@Component({
  selector: 'app-cabecera-tarea',
  standalone: false,
  templateUrl: './cabecera-tarea.component.html',
  styleUrl: './cabecera-tarea.component.css',
})
export class CabeceraTarea {

  /*------------ DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ------------*/

    /* Parámetros que recibirá desde el componente padre. Esto debería cambiarse 
      en la lógica final, ya que debería trabajarse con objetos de tipo TareaModel, en
      lugar de con parámetros sueltos.
      Lo introduzco así para una maquetación más dinámica.
    */
    @Input() tarea!: Tarea;  
    @Input() destino!: "" | "tabla-dashboard" | "tabla-tareas" | "tarjeta" | "detalle";

  /*-------------------------------------------------------------------*/


  /*------------ LÓGICA PARA OBTENER EL ICONO DE LA TAREA ------------ */

    // Obtener el icono correspondiente a cada categoría
    obtenerIcono(): string {

      switch (this.tarea.categoria) {

        case 'Servicio de bebidas':
          return '/icons/bebida.svg';

        case 'Servicio de comida':
          return '/icons/comida.svg';

        case 'Compras':
          return '/icons/compras.svg';

        case 'Juegos y deportes':
          return '/icons/juego.svg';

        case 'Orden y limpieza':
          return '/icons/limpieza.svg';

        case 'Música y espectáculos':
          return '/icons/musica.svg';
    
        case 'Infraestructuras y sonido':
          return '/icons/montaje.svg';

        case 'Seguridad':
          return '/icons/seguridad.svg';

        case 'Visitas institucionales':
          return '/icons/visita.svg';

        case 'Asamblea':
          return '/icons/asamblea.svg';

        default:
          return '/icons/default.png';

      }

    }

  /*-------------------------------------------------------------------*/

}
