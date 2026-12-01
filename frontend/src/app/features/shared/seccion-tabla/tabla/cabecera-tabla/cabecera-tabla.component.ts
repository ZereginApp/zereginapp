import { Component, Input} from '@angular/core';

@Component({
  selector: 'thead[appCabeceraTabla]',
  standalone: false,
  templateUrl: './cabecera-tabla.component.html',
  styleUrl: './cabecera-tabla.component.css',
})
export class CabeceraTabla {

    // ARRAY DE TITULOS DE LAS COLUMNAS QUE RECIBE DEL COMPONENTE PADRE
    @Input() titulosColumnas: string[] = [];

}
