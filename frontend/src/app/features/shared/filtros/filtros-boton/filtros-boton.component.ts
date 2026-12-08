import { Component, Input, Output, EventEmitter, OnInit } from '@angular/core';

export interface Filtro {
    nombre: string;
    cantidad: number;
    color: string;
    tamano:"Pequeño"|"Grande";
}

@Component({
    selector: 'app-filtros-boton',
    standalone: false,
    templateUrl: './filtros-boton.component.html',
    styleUrl: './filtros-boton.component.css'
})

export class FiltrosBoton implements OnInit {

  /*------------ DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ------------*/

    // ARRAY DE FILTROS QUE RECIBE DEL COMPONENTE PADRE
    @Input() filtrosBoton: Filtro[] = [];

  /*----------------------------------------------------------------*/


  /*------------------------- COMUNICACIÓN --------------*----------*/  

    // EVENTO PARA COMUNICAR AL PADRE EL FILTRO SELECCIONADO
    @Output() filtroSeleccionado = new EventEmitter<string>();

  /*----------------------------------------------------------------*/


  /*------------------------- FILTRO ACTIVO -------------------------*/

    // FILTRO ACTIVO
    filtroActivo: string = '';

    ngOnInit() {

        // SELECCIONAR EL FILTRO "TODAS" POR DEFECTO
        const filtroTodas = this.filtrosBoton.find(filtro => filtro.nombre === 'Todas');

        if (filtroTodas) {
            this.seleccionarFiltro(filtroTodas.nombre);
        }

    }

    // ACTUALIZAR EL FILTRO ACTIVO Y COMUNICARLO AL PADRE
    seleccionarFiltro(nombre: string) {

        this.filtroActivo = nombre;

        this.filtroSeleccionado.emit(nombre);

    }

  /*----------------------------------------------------------------*/

}