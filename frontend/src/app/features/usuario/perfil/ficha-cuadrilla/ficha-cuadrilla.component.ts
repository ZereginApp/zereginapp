import { Component, Input } from '@angular/core';
import { Participante, calcularAntiguedad } from '../../../../models/participante.model';

@Component({
  selector: 'app-ficha-cuadrilla',
  standalone: false,
  templateUrl: './ficha-cuadrilla.component.html',
  styleUrl: './ficha-cuadrilla.component.css',
})

export class FichaCuadrilla {

  /*---------- DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ---------- */

  @Input() participante!: Participante;

  /*----------------------------------------------------------------*/  


  /*----- LÓGICA PARA CALCULAR LA ANTIGÜEDAD DEL PARTICIPANTE ----- */
  
  calcularAntiguedad(): number {
      return calcularAntiguedad(this.participante);
  }

  /*----------------------------------------------------------------*/  

}
