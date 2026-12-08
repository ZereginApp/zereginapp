import { Component, Input } from '@angular/core';
import { Output, EventEmitter } from '@angular/core';
import { Participante } from '../../../../../models/participante.model';

@Component({
  selector: 'app-restablecer-contrasena-modal',
  standalone: false,
  styleUrl: './restablecer-contrasena-modal.component.css',
  templateUrl: './restablecer-contrasena-modal.component.html',
})

export class RestablecerContrasenaModal {

    /*------------ DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ------------*/

      @Input() participante!:Participante;

    /*-------------------------------------------------------------------*/


    /*--------------------------- COMUNICACIÓN --------------------------*/

      // Evento para cerrar el modal.
      @Output() cerrarRestablecer = new EventEmitter<void>();

    /*-------------------------------------------------------------------*/


    /*------------------ RESTABLECIMIENTO DE CONTRASEÑA -----------------*/   

      mostrarContrasenaRestablecida: boolean = false;

      generarContrasena() {

        //Introducir código para generar la contraseña y actualizar en la BBDD

        // Cuando todo haya terminado, mostramos la ventana con el token
          this.mostrarContrasenaRestablecida = true;
      }

    /*-------------------------------------------------------------------*/
    
}
