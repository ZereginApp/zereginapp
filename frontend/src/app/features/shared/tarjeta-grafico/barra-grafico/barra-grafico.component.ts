import { Component, Input } from '@angular/core';

@Component({
    selector: 'app-barra-grafico',
    standalone: false,
    templateUrl: './barra-grafico.component.html',
    styleUrl: './barra-grafico.component.css',
})

export class BarraGrafico {

  /*------------ DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ------------*/

    @Input() tituloBarra!:string;
    @Input() comentarioBarra:string="";
    @Input() etiquetaBarra!:string;
    @Input() colorEtiquetaBarra!: "Azul" | "Verde" | "Naranja" | "Rojo" | "Gris";      

    // ARRAY CON LOS SEGMENTOS: VALOR, ETIQUETA Y COLOR
    @Input() segmentos: [number, string, string][] = [];

    // VALOR MÁXIMO QUE PUEDE ALCANZAR LA BARRA
    @Input() valorMaximoBarra: number = 0;

  /*-------------------------------------------------------------------*/


  /*-------------------- CÁLCULOS DE LOS GRÁFICOS ---------------------*/  

    // SUMA DE LOS VALORES DE TODOS LOS SEGMENTOS
    get totalSegmentos(): number {

        return this.segmentos.reduce(
            (total, segmento) => total + segmento[0],
            0
        );

    }

    // CALCULA LAS PLAZAS LIBRES RESTANDO LOS SEGMENTOS AL MÁXIMO
    get plazasLibres(): number {

        return this.valorMaximoBarra - this.totalSegmentos;

    }

    // COMPRUEBA QUE LA CONFIGURACIÓN DE LA BARRA SEA VÁLIDA
    get configuracionValida(): boolean {

        return (
            this.valorMaximoBarra > 0 &&
            this.segmentos.length <= 12 &&
            this.segmentos.every(segmento => segmento[0] >= 0) &&
            this.totalSegmentos <= this.valorMaximoBarra
        );
        
    }

  /*-------------------------------------------------------------------*/

}