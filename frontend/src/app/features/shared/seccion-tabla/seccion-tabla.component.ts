import { Component, EventEmitter, Input, Output } from '@angular/core';

// ESTRUCTURA DE CADA FILTRO
export interface FiltradoBoton {
    nombre: string;
    cantidad: number;
    color: string;
    tamano:"Pequeño"|"Grande";
}

@Component({
  selector: 'app-seccion-tabla',
  standalone: false,
  templateUrl: './seccion-tabla.component.html',
  styleUrl: './seccion-tabla.component.css',
})

export class SeccionTabla {

  /*------------ DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ------------*/

    @Input() titulo!: string;
    @Input() contador: string = '';
    @Input() descripcion: string = '';

    // PLACEHOLDER DEL FILTRO DE CAMPO DE TEXTO, EN CASO DE QUE LO HAYA
    @Input() filtroTexto: string = '';

    // ARRAY DE FILTROS DE BOTÓN QUE RECIBE DEL COMPONENTE PADRE, EN CASO DE QUE LOS HAYA
    @Input() filtrosBoton: FiltradoBoton[] = [];

  /*-------------------------------------------------------------------*/

    @Output() textoCambiado = new EventEmitter<string>();
    @Output() filtroSeleccionado = new EventEmitter<string>();

}
