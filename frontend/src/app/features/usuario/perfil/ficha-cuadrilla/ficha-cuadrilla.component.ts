import { Component, Input } from '@angular/core';
import { Participante, calcularAntiguedad } from '../../../../models/participante.model';

@Component({
  selector: 'app-ficha-cuadrilla',
  standalone: false,
  templateUrl: './ficha-cuadrilla.component.html',
  styleUrl: './ficha-cuadrilla.component.css',
})
export class FichaCuadrilla {

  // DATOS QUE RECIBE DEL COMPONENTE PADRE
  @Input() participante!: Participante;

  // Calcula la antigüedad del participante en años.
  calcularAntiguedad(): number {
      return calcularAntiguedad(this.participante);
  }

}
