import { Component, Input } from '@angular/core';

// ESTRUCTURA DE CADA FILTRO
export interface FiltradoBoton {
    nombre: string;
    cantidad: number;
    color: string;
    tamano:"Pequeño"|"Grande";
}

@Component({
  selector: 'app-filtros',
  standalone: false,
  templateUrl: './filtros.component.html',
  styleUrl: './filtros.component.css',
})

export class Filtros {

  /*------------ DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ------------*/

    // PLACEHOLDER DEL FILTRO DE CAMPO DE TEXTO, EN CASO DE QUE LO HAYA
    @Input() filtroTexto: string="";

    // ARRAY DE FILTROS DE BOTÓN QUE RECIBE DEL COMPONENTE PADRE, EN CASO DE QUE LOS HAYA
    @Input() filtrosBoton: FiltradoBoton[] = [];

  /*----------------------------------------------------------------*/

}
