import { Component, Input } from '@angular/core';
import { Participante, calcularAntiguedad } from '../../../models/participante.model';


@Component({
  selector: 'app-cabecera-participante',
  standalone: false,
  templateUrl: './cabecera-participante.component.html',
  styleUrl: './cabecera-participante.component.css',
})
export class CabeceraParticipante {

  // Indica si la imagen del avatar se ha cargado correctamente.
  imagenCargada: boolean = true;

  // DATOS QUE RECIBE DEL COMPONENTE PADRE
  @Input() participante!: Participante;

  @Input() destino!: "Perfil" | "Ficha" | "Tabla" | "Asignar";

  // Calcula la antigüedad del participante en años.
  calcularAntiguedad(): number {
      return calcularAntiguedad(this.participante);
  }

}