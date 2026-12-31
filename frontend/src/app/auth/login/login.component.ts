import { Component } from '@angular/core';
import { Router } from '@angular/router';
import { Auth } from '../../services/auth/auth.service';
import { HttpErrorResponse } from '@angular/common/http';

@Component({
  selector: 'app-login',
  standalone: false,
  templateUrl: './login.component.html',
  styleUrl: './login.component.css',
})

export class Login {

  constructor(private router: Router, private auth: Auth) {}

  /*-------- INICIAR EL COMPONENTE CON SUS MODALES OCULTOS -------- */

    /* En este caso se trata del modal para solicitar al administrador
      un restablecimiento de contraseña por olvido de la misma
    */   
    mostrarOlvidoContrasenaModal: boolean = false;

  /*----------------------------------------------------------------*/


  /*----------- LÓGICA PARA MOSTRAR Y OCULTAR CONTRASEÑA ----------- */

    // Controla si la contraseña se muestra o permanece oculta
    mostrarContrasena: boolean = false;

    // Alterna entre mostrar y ocultar la contraseña
    alternarContrasena(): void {
        this.mostrarContrasena = !this.mostrarContrasena;
    }

  /*----------------------------------------------------------------*/


  /*----------------- LÓGICA PARA INICIO DE SESIÓN ---------------- */  

    email = '';
    contrasena = '';
    mantenerSesion = false;
    cargando = false;
    mensajeError = '';

    iniciarSesion(event: Event): void {

      // Evita que el formulario recargue la página
      event.preventDefault();

      if(this.cargando || !this.email.trim()|| !this.contrasena){
        return
      }

      this.mensajeError = '';
      this.cargando = true;

      this.auth.iniciarSesion({
        email: this.email.trim(),
        contrasena: this.contrasena,
        recordar: this.mantenerSesion,
      }).subscribe({
        next: () => {
          this.cargando = false;
          this.router.navigate([this.auth.rutaInicioPorRol()])
        },
        error: (err: HttpErrorResponse) => {
          this.cargando = false;
          if(err.status === 422) {
            this.mensajeError = 'La dirección de correo electrónico o la contraseña no son correctos.'
          } else if (err.status === 403) {
            this.mensajeError = 'Tu cuenta está dada de baja. Contacta con la junta.'
          } else if (err.status === 429) {
            this.mensajeError = 'Demasiados intentos. Espera un minuto.'
          } else {
            this.mensajeError = 'No se ha podido conectar con el servidor. Inténtalo de nuevo.'
          }
        }
      })

    }

  /*----------------------------------------------------------------*/  

}

