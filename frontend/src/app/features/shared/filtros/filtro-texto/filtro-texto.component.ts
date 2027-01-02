import { Component, EventEmitter, Input, Output } from '@angular/core';

@Component({
  selector: 'app-filtro-texto',
  standalone: false,
  templateUrl: './filtro-texto.component.html',
  styleUrl: './filtro-texto.component.css',
})
export class FiltroTexto {

  /*------------ DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ------------*/

    // PLACEHOLDER DEL FILTRO DE CAMPO DE TEXTO, EN CASO DE QUE LO HAYA
    @Input() filtroTexto: string = '';

  /*----------------------------------------------------------------*/

    @Output() textoCambiado = new EventEmitter<string>();

    alEscribir(event: Event): void {
      const valor = (event.target as HTMLInputElement).value;
      this.textoCambiado.emit(valor);
    }

}
