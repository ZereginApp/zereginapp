import { Component, Input } from '@angular/core';

@Component({
  selector: 'app-cabecera-tarea',
  standalone: false,
  templateUrl: './cabecera-tarea.component.html',
  styleUrl: './cabecera-tarea.component.css',
})
export class CabeceraTarea {

    /* Parámetros que recibirá desde el componente padre. Esto debería cambiarse 
      en la lógica final, ya que debería trabajarse con objetos de tipo TareaModel, en
      lugar de con parámetros sueltos.
      Lo introduzco así para una maquetación más dinámica.
  */
  @Input() nombre!: string;
  @Input() categoria: "" | "Servicio de bebidas" | "Servicio de comida" | "Compras" | "Juegos y deportes" | "Orden y limpieza" | "Música y espectáculos" | "Infraestructuras y sonido" | "Seguridad" | "Visitas institucionales" | "Asamblea" = "";
  @Input() destino!: "" | "tabla" | "tarjeta" | "detalle";
  @Input() descripcionCorta: string=""; 

  /*----------- LÓGICA PARA OBTENER EL ICONO DE LA TAREA ---------- */

  // Obtener el icono correspondiente a cada categoría
  obtenerIcono(categoria: string): string {

    switch (categoria) {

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
  /*----------------------------------------------------------------*/  

}
