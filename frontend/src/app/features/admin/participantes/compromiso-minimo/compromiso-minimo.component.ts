import { Component, Input, OnInit } from '@angular/core';

@Component({
  selector: 'app-compromiso-minimo',
  standalone: false,
  templateUrl: './compromiso-minimo.component.html',
  styleUrl: './compromiso-minimo.component.css',
})

export class CompromisoMinimo implements OnInit {

  /*---------- DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ---------- */

    @Input() compromisoMinimo: number = 0;
    @Input() tipoCompromiso: "horas" | "tareas" = "horas";

  /*----------------------------------------------------------------*/   


  /*-------------- VALORES INTERNOS QUE SE GESTIONAN -------------- */

    compromisoMinimoActual: number = 0;
    tipoCompromisoActual: "horas" | "tareas" = "horas";

  /*----------------------------------------------------------------*/   


  /*------------------ VISIBILIDAD DEL FORMULARIO ----------------- */
  
    mostrarFormulario: boolean = false;

  /*----------------------------------------------------------------*/  


  /*--------------------- LÓGICA DEL FORMULARIO ------------------- */

    // Inicializar los valores internos con los recibidos del componente padre.
    ngOnInit(): void {

      this.compromisoMinimoActual = this.compromisoMinimo;
      this.tipoCompromisoActual = this.tipoCompromiso;

    }

    // Abrir el formulario para establecer o editar el compromiso.
    abrirFormulario(): void {

      this.mostrarFormulario = true;

    }


    // Cerrar el formulario sin guardar los cambios.
    cancelarEdicion(): void {

      this.mostrarFormulario = false;

    }


    // Guardar el compromiso mínimo introducido.
    guardarCompromiso(event: Event): void {

      event.preventDefault();

      const formulario = event.currentTarget as HTMLFormElement;

      // Comprobar que todos los campos son válidos.
      if (!formulario.checkValidity()) {

        formulario.reportValidity();
        return;

      }

      const datos = new FormData(formulario);

      // Recoger los valores introducidos.
      this.compromisoMinimoActual = Number(datos.get('cantidad'));
      this.tipoCompromisoActual = datos.get('tipo') as "horas" | "tareas";

      // Cerrar el formulario.
      this.mostrarFormulario = false;

    }

  /*----------------------------------------------------------------*/ 

}