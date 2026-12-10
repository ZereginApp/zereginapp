import { Component } from '@angular/core';

@Component({
  selector: 'app-notificacion-push',
  standalone: false,
  templateUrl: './notificacion-push.component.html',
  styleUrl: './notificacion-push.component.css',
})

export class NotificacionPush {


  /*------------------ LÓGICA DEL BOTÓN DE ENVÍO ------------------- */

    texto = '';
    mostrarResultado = false;

    actualizarTexto(valor: string): void {
        this.texto = valor;
        this.mostrarResultado = false;
    }

    confirmar(): void {
        if (!this.texto.trim() || this.mostrarResultado) {
            return;
        }
        
        this.mostrarResultado = true;
    }

  /*----------------------------------------------------------------*/
  
}
