import { Component, Input } from '@angular/core';
import { Participante } from '../../../../models/participante.model';
import { Tarea } from '../../../../models/tarea.model';

@Component({
  selector: 'app-miembros-sin-tarea',
  standalone: false,
  templateUrl: './miembros-sin-tarea.component.html',
  styleUrl: './miembros-sin-tarea.component.css',
})

export class MiembrosSinTarea {


  /*---------- DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ---------- */

    // Número total de personas que no tienen tareas asignadas.
    @Input() personasSinTarea!: number;

    // Número máximo de tarjetas que se mostrarán en este componente.
    @Input() maxPersonasPorPagina!: number;

    // Lista de participantes que no tienen tareas asignadas.
    @Input() miembrosSinTarea: Participante[] = [];

    // Recibe la lista completa de tareas del componente padre
    @Input() tareas: Tarea[] = [];

  /*----------------------------------------------------------------*/ 
  
}