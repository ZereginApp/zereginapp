import { Component, Input } from '@angular/core';

@Component({
  selector: 'app-cabecera-seccion-componente',
  standalone: false,
  templateUrl: './cabecera-seccion-componente.component.html',
  styleUrl: './cabecera-seccion-componente.component.css',
})
export class CabeceraSeccionComponente {

  // DATOS QUE RECIBE DEL COMPONENTE PADRE
    @Input() titulo!: string;
    @Input() contador: string ="";
    @Input() descripcion: string="";

}
