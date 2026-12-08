import { Component, Input } from '@angular/core';

// ESTRUCTURA DE CADA FILTRO
export interface FiltradoBoton {
    nombre: string;
    cantidad: number;
    color: string;
    tamano:"Pequeño"|"Grande";    
}

@Component({
  selector: 'app-lista-tareas',
  standalone: false,
  templateUrl: './lista-tareas.component.html',
  styleUrl: './lista-tareas.component.css',
})

export class ListaTareas {

  /*------------ DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ------------*/

    @Input() titulo!: string;
    @Input() contador: string="";
    @Input() descripcion: string="";

    // PLACEHOLDER DEL FILTRO DE CAMPO DE TEXTO, EN CASO DE QUE LO HAYA
    @Input() filtroTexto: string="";

    // ARRAY DE FILTROS DE BOTÓN QUE RECIBE DEL COMPONENTE PADRE, EN CASO DE QUE LOS HAYA
    @Input() filtrosBoton: FiltradoBoton[] = [];

  /*-------------------------------------------------------------------*/

}
