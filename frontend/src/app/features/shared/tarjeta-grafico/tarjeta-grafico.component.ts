import { Component, Input, ContentChild, ElementRef } from '@angular/core';

@Component({
  selector: 'app-tarjeta-grafico',
  standalone: false,
  templateUrl: './tarjeta-grafico.component.html',
  styleUrl: './tarjeta-grafico.component.css',
})
export class TarjetaGrafico {

  @ContentChild('[tarjeta-icono]', { read: ElementRef })
  iconoTarjeta?: ElementRef;

  @Input() tituloTarjeta!:string;
  @Input() descripcionTarjeta!:string;
  @Input() etiquetaTarjeta:string = "";
  @Input() categoriasTarjeta: [string, string][] = [];

  @Input() resumenTarjeta!:string;
  @Input() comentarioFinalTarjeta!:string;
  @Input() porcentajeFinalTarjeta:string = "";
  @Input() colorPorcentajeFinal: "Azul" | "Verde" | "Rojo" | "Naranja" | "Gris" = "Gris";
}
