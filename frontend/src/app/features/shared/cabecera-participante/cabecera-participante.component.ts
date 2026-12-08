import { Component, Input } from '@angular/core';
import { Participante, calcularAntiguedad } from '../../../models/participante.model';

@Component({
  selector: 'app-cabecera-participante',
  standalone: false,
  templateUrl: './cabecera-participante.component.html',
  styleUrl: './cabecera-participante.component.css',
})

export class CabeceraParticipante {

  /*------------ DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ------------*/

    @Input() participante!: Participante;
    @Input() destino!: "Perfil" | "Ficha" | "Tabla" | "Asignar" | "ModalAsignar";

  /*------------------------------------------------------------------*/
  

  /*------ COMPROBACIÓN DE QUE EL AVATAR SE CARGA CORRECTAMENTE ------*/

    // Indica si la imagen del avatar se ha cargado correctamente.
    imagenCargada: boolean = true;

  /*------------------------------------------------------------------*/


  /*-------------------- CÁLCULO DE LA ANTIGÜEDAD --------------------*/

    calcularAntiguedad(): number {
        return calcularAntiguedad(this.participante);
    }

  /*------------------------------------------------------------------*/

}