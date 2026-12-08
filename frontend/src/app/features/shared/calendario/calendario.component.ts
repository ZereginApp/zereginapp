import { Component, EventEmitter, Output } from '@angular/core';
import { CalendarioService } from '../../../services/calendario/calendario.service';

@Component({
  selector: 'app-calendario',
  standalone: false,
  templateUrl: './calendario.component.html',
  styleUrl: './calendario.component.css'
})

export class Calendario {

  /*-------------- LÓGICA DEL CALENDARIO --------------- */

  // Inyectar el servicio que contiene la lógica del calendario
  constructor(public calendario: CalendarioService) {}

  /*---------------------------------------------------- */
  
}
