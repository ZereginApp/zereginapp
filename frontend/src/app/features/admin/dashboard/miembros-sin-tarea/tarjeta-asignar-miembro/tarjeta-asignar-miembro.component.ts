import { Component, Input } from '@angular/core';
import { Participante} from '../../../../../models/participante.model';

@Component({
  selector: 'app-tarjeta-asignar-miembro',
  standalone: false,
  templateUrl: './tarjeta-asignar-miembro.component.html',
  styleUrl: './tarjeta-asignar-miembro.component.css',
})
export class TarjetaAsignarMiembro {

  // DATOS QUE RECIBE DEL COMPONENTE PADRE
  @Input() participante!: Participante;

}
