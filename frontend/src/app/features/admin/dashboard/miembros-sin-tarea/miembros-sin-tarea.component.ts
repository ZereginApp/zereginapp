import { Component, Input } from '@angular/core';
import { Participante } from '../../../../models/participante.model';

@Component({
  selector: 'app-miembros-sin-tarea',
  standalone: false,
  templateUrl: './miembros-sin-tarea.component.html',
  styleUrl: './miembros-sin-tarea.component.css',
})
export class MiembrosSinTarea {

  // Número total de personas que no tienen tareas asignadas.
  @Input() personasSinTarea!: number;

  // Número máximo de tarjetas que se mostrarán en este componente.
  @Input() maxPersonasPorPagina!: number;

  // Lista de participantes que no tienen tareas asignadas.
  @Input() miembrosSinTarea: Participante[] = [];

}