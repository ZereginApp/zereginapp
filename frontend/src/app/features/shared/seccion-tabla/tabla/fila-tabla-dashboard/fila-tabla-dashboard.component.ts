import { Component, Input } from '@angular/core';
import { Tarea } from '../../../../../models/tarea.model';
import { Router } from '@angular/router';

@Component({
  selector: 'tr[appFilaTablaDashboard]',
  standalone: false,
  templateUrl: './fila-tabla-dashboard.component.html',
  styleUrl: './fila-tabla-dashboard.component.css',
})

export class FilaTablaDashboard {

  /*------------ DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ------------*/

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