import { Component } from '@angular/core';
import { Output, EventEmitter } from '@angular/core';

@Component({
  selector: 'app-cambiar-contrasena-modal',
  standalone: false,
  templateUrl: './cambiar-contrasena-modal.component.html',
  styleUrl: './cambiar-contrasena-modal.component.css',
})

export class CambiarContrasenaModal {

  /*------------------ LÓGICA DEL BOTÓN DE CERRAR ------------------ */
    @Output() cerrarCambiarContrasena = new EventEmitter<void>();
  /*--------------------------**-------------------------------------*/

  /*----------- LÓGICA PARA MOSTRAR Y OCULTAR CONTRASEÑA ----------- */

    // Controla si la contraseña se muestra o permanece oculta
    mostrarContrasenaActual: boolean = false;
    mostrarContrasenaNueva: boolean = false;
    mostrarConfirmarContrasena: boolean = false;

    // Alterna entre mostrar y ocultar la contraseña
    alternarContrasenaActual(): void {
        this.mostrarContrasenaActual = !this.mostrarContrasenaActual;
    }

    alternarContrasenaNueva(): void {
        this.mostrarContrasenaNueva = !this.mostrarContrasenaNueva;
    }

    alternarConfirmarContrasena(): void {
        this.mostrarConfirmarContrasena = !this.mostrarConfirmarContrasena;
    }

  /*----------------------------------------------------------------*/


  /*--------- LÓGICA PARA COMPROBAR LA CONTRASEÑA NUEVA ----------- */

    // Controla si la contraseña nueva y su confirmación coinciden
    contrasenasCoinciden: boolean = false;

    // Comprueba si la contraseña nueva y su confirmación son iguales
    comprobarCoincidenciaContrasenas(): void {

      // Recuperamos los valores de ambos campos
      const contrasenaNueva = (document.getElementById('contrasena-nueva') as HTMLInputElement).value;
      const confirmarContrasena = (document.getElementById('confirmacion-contrasena') as HTMLInputElement).value;

      // Solo mostramos el mensaje cuando ambos campos tienen contenido
      this.contrasenasCoinciden = confirmarContrasena.length > 0 && contrasenaNueva.length > 0 && confirmarContrasena === contrasenaNueva;

    }

  /*----------------------------------------------------------------*/


  /*---------- LÓGICA DEL MENSAJE DE ÉXITO EN SOLICITUD ------------ */

    mostrarResultado: boolean = false;

    async cambiarContrasena(event: Event) {

      event.preventDefault();

      this.comprobarCoincidenciaContrasenas();

      if (this.mostrarResultado || !this.contrasenasCoinciden) {
        return;
      }
      
      //Introducir código para generar la invitación y crear a la persona participante en la BBDD

      // Cuando todo haya terminado, mostramos la ventana con el token
        this.mostrarResultado = true;

    }

  /*----------------------------------------------------------------*/

}
