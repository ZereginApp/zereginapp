import { Component, Input } from '@angular/core';

@Component({
    selector: 'app-tarjeta-resumen',
    standalone: false,
    templateUrl: './tarjeta-resumen.component.html',
    styleUrl: './tarjeta-resumen.component.css',
})

export class TarjetaResumen {

  /*------------ DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ------------*/

    @Input() titulo!: string;
    @Input() color!: "" | "azul" | "rojo" | "verde" | "naranja" | "gris" ;
    @Input() dato1!:string;
    @Input() fraccion1:number=0;
    @Input() coletilla1:string="";
    @Input() etiqueta1:string="";
    @Input() dato2:string="";
    @Input() fraccion2:number=0;
    @Input() coletilla2:string="";
    @Input() etiqueta2:string="";
    @Input() comentario:string="";

  /*-------------------------------------------------------------------*/
  
}