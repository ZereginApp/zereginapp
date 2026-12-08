import { Component, Input } from '@angular/core';

@Component({
  selector: 'app-cabecera-principal-componente',
  standalone: false,
  templateUrl: './cabecera-principal-componente.component.html',
  styleUrl: './cabecera-principal-componente.component.css',
})
export class CabeceraPrincipalComponente {

  /*------------ DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ------------*/

    @Input() titulo!: string;
    @Input() cuadrilla: string ="";
    @Input() antiguedad: number = -1;
    @Input() descripcion: string="";
    @Input() nombre: string="";    

  /*----------------------------------------------------------------*/
  
}
