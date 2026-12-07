import { Component, Input } from '@angular/core';

@Component({
  selector: 'app-compromiso-minimo',
  standalone: false,
  templateUrl: './compromiso-minimo.component.html',
  styleUrl: './compromiso-minimo.component.css',
})
export class CompromisoMinimo {

  @Input() compromisoMinimo: number = 0;
  @Input() tipoCompromiso: "horas" | "tareas" = "horas";

}
