import { Component, Input } from '@angular/core';
import { Tarea } from '../../../../../models/tarea.model';

@Component({
  selector: 'tr[appFilaTablaDashboard]',
  standalone: false,
  templateUrl: './fila-tabla-dashboard.component.html',
  styleUrl: './fila-tabla-dashboard.component.css',
})
export class FilaTablaDashboard {

    // Recibir todos los datos de la tarea mediante el modelo.
    @Input() tarea!: Tarea;

}