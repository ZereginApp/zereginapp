import { Component, Input} from '@angular/core';

@Component({
  selector: 'app-main-navigation',
  standalone: false,
  templateUrl: './main-navigation.component.html',
  styleUrl: './main-navigation.component.css',
})

export class MainNavigation {

  /*----------------- LÓGICA PARA RECIBIR EL MODO ----------------- */

    /* Con esta lógica recibe el modo del componente padre y mostrará
       un contenido u otro en función de si es modo usuario o admin.
    */
    @Input() modo: 'admin' | 'usuario' = 'usuario';
    
  /*----------------------------------------------------------------*/


  /*------- LÓGICA PARA RECIBIR EL ID DEL USUARIO LOGUEADO -------- */
    /* Habrá que introducir algo de lógica para que reciba el id del
       usuario que haya hecho login (Por ejemplo, a través del
       sessionStorage) y sustituir "BST-P-0001" por este valor
    */
    id_usuario:string = "BST-P-0001";

  /*----------------------------------------------------------------*/

}
