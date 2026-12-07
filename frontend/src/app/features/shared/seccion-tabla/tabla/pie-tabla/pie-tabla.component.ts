import { Component, Input, Output, EventEmitter, OnChanges } from '@angular/core';

@Component({
  selector: 'div[appPieTabla]',
  standalone: false,
  templateUrl: './pie-tabla.component.html',
  styleUrl: './pie-tabla.component.css',
})
export class PieTabla {

    // ======================================================
    // INPUTS: INFORMACIÓN Y CONFIGURACIÓN
    // ======================================================

    @Input() tipoElemento!: "tarea" | "participante";

    @Input() numeroElementos: number = 0;

    @Input() maxElementosPagina: number = 7;

    // Texto de información adicional.
    @Input() informacionEstado: string = '';

    // Texto del botón principal.
    @Input() textoBotonPrincipal: string = '';

    // Texto del botón de exportación.
    @Input() textoBotonExportar: string = 'Exportar plantilla (PDF)';


    // ======================================================
    // OUTPUTS: EVENTOS PARA EL COMPONENTE PADRE
    // ======================================================

    // Comunicar al padre que se pulsa el botón principal.
    @Output() accionPrincipal = new EventEmitter<void>();

    // Comunicar al padre que se pulsa el botón de exportar.
    @Output() exportar = new EventEmitter<void>();

    
    /*------------ OUTPUTS DEL COMPONENTE ---------- */

    // Comunicar al componente padre qué página ha seleccionado el usuario.
    @Output() paginaCambiada = new EventEmitter<number>();

    /*---------------------------------------------- */


    // ======================================================
    // LÓGICA DE LA PAGINACIÓN
    // ======================================================

    /*------------ VARIABLES DE PAGINACIÓN ---------- */

    // Página seleccionada actualmente.
    paginaActual: number = 1;

    // Calcular automáticamente el número total de páginas.
    get totalPaginas(): number {
        if (this.maxElementosPagina <= 0 || this.numeroElementos <= 0) {
            return 0;
        }

        return Math.ceil(this.numeroElementos / this.maxElementosPagina);
    }

    // Generar automáticamente un array con todos los números de página.
    get paginas(): number[] {
        return Array.from(
            { length: this.totalPaginas },
            (_, indice) => indice + 1
        );
    }

    /*----------------------------------------------- */


    /*------------ CONTROL DE CAMBIOS ---------- */

    // Comprobar si cambian los datos recibidos desde el componente padre.
    ngOnChanges(): void {

        // Si disminuye el número de páginas y la página actual deja de existir,
        // seleccionar automáticamente la última página disponible.
        if (this.totalPaginas === 0) {
            this.paginaActual = 1;
        }
        else if (this.paginaActual > this.totalPaginas) {
            this.paginaActual = this.totalPaginas;
            this.paginaCambiada.emit(this.paginaActual);
        }
    }

    /*------------------------------------------ */


    /*------------ MÉTODOS DE PAGINACIÓN ---------- */

    // Cambiar a una página determinada.
    cambiarPagina(pagina: number): void {

        // Comprobar que la página está dentro del rango permitido.
        if (pagina >= 1 && pagina <= this.totalPaginas) {

            this.paginaActual = pagina;

            // Comunicar al componente padre la página seleccionada.
            this.paginaCambiada.emit(this.paginaActual);
        }
    }

    // Pasar a la página anterior.
    paginaAnterior(): void {
        this.cambiarPagina(this.paginaActual - 1);
    }

    // Pasar a la página siguiente.
    paginaSiguiente(): void {
        this.cambiarPagina(this.paginaActual + 1);
    }

    /*----------------------------------------------*/
}
