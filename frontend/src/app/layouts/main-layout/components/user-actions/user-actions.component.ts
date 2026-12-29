import { Component, Input} from '@angular/core';
import { Router } from '@angular/router';
import { Auth } from '../../../../services/auth/auth.service';

@Component({
  selector: 'app-user-actions',
  standalone: false,
  templateUrl: './user-actions.component.html',
  styleUrl: './user-actions.component.css',
})

export class UserActions {

  constructor(private router: Router, public auth: Auth) {}

  /*----------------- LÓGICA PARA RECIBIR EL MODO ----------------- */

    /* Con esta lógica recibe el modo del componente padre y mostrará
       un contenido u otro en función de si es modo usuario o admin.
    */
    @Input() modo: 'admin' | 'usuario' = 'usuario';
    
  /*----------------------------------------------------------------*/


  /*--------------- LÓGICA PARA EL CIERRE DE SESIÓN --------------- */

    cerrarSesion(): void {

      this.auth.cerrarSesion().subscribe({
        next:() => {
          this.router.navigate(['/login'])
        },
        error: () => {
          this.router.navigate(['/login'])
        },
      })
      
    }

  /*----------------------------------------------------------------*/

}
