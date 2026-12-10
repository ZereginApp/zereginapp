import { Component, Input } from '@angular/core';

@Component({
  selector: 'app-seccion-resumen',
  standalone: false,
  templateUrl: './seccion-resumen.component.html',
  styleUrl: './seccion-resumen.component.css',
})

export class SeccionResumen {

  /*------------ DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ------------*/
  
    @Input() titulo!: string;
    @Input() contador: string="";
    @Input() descripcion: string="";

  /*-------------------------------------------------------------------*/

}
