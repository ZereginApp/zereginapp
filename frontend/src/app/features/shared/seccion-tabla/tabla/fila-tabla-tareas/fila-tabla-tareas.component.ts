import { Component, Input } from '@angular/core';
import { Tarea } from '../../../../../models/tarea.model';
import { Router } from '@angular/router';

@Component({
  selector: 'tr[appFilaTablaTareas]',
  standalone: false,
  templateUrl: './fila-tabla-tareas.component.html',
  styleUrl: './fila-tabla-tareas.component.css',
})

export class FilaTablaTareas {

  /*------------ DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ------------*/

    // Recibir todos los datos de la tarea mediante el modelo.
    @Input() tarea!: Tarea;

  /*----------------------------------------------------------------*/
  

  /*------------------ LÓGICA DEL BOTÓN GESTIONAR ------------------ */

    constructor(private router: Router) {}

    gestionarTarea(): void {

        this.router.navigate(
            ['/admin/tareas-admin', this.tarea.id],
            {
                state: { tarea: this.tarea }
            }
        );

    }

  /*----------------------------------------------------------------*/

}
