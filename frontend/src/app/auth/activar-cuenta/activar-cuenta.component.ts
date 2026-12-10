import { Component } from '@angular/core';
import { Participante } from '../../models/participante.model';

@Component({
  selector: 'app-activar-cuenta',
  standalone: false,
  templateUrl: './activar-cuenta.component.html',
  styleUrl: './activar-cuenta.component.css',
})

export class ActivarCuenta {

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
      this.contrasenasCoinciden =
        confirmarContrasena.length > 0 &&
        contrasenaNueva.length > 0 &&
        confirmarContrasena === contrasenaNueva;

    }

  /*----------------------------------------------------------------*/


  /*---------- LÓGICA DEL MENSAJE DE ÉXITO EN SOLICITUD ------------ */

    mostrarResultado: boolean = false;

    async cambiarContrasena(event: Event) {

      event.preventDefault();

      //Primero tiene que comprobar que todos los campos están rellenados. Sino, no hará nada (Ahora mismo como lo tengo muestra el resultado cuando pulso el botón)

      //Introducir código para generar la invitación y crear a la persona participante en la BBDD

      // Cuando todo haya terminado, mostramos la ventana con el token
        this.mostrarResultado = true;

    }

  /*----------------------------------------------------------------*/


  /*---------------------- DATOS DE PRUEBA ------------------------ */

    //Datos de un participante de ejemplo para mostrar en la cabecera de la activación de cuenta. 
    // En un futuro se sustituirá por datos reales de la BBDD según el participante que haya iniciado sesión.
    participante: Participante = {

      id: 'BST-P-0001',
      nombre: 'Ane',
      apellidos: 'García Mendizabal',
      categoria: 'Neska',
      email: 'ane.garcia@basatiak.eus',
      telefono: '652233654',
      fechaAlta: new Date(2022, 4, 14),
      avatar: 0,
      cuadrilla: 'Basatiak',
      rolInterno: 'Usuario/a',
      estadoCuenta: 'Cuenta activa',
      cuota: 'Al corriente',
      tareas: 2,
      numHorasCompromiso: 6

  };

  /*----------------------------------------------------------------*/

}