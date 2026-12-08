import { Component, Input, OnInit } from '@angular/core';
import { Participante, calcularAntiguedad } from '../../../../../models/participante.model';
import { Router } from '@angular/router';

@Component({
  selector: 'tr[appFilaTablaParticipantes]',
  standalone: false,
  templateUrl: './fila-tabla-participantes.component.html',
  styleUrl: './fila-tabla-participantes.component.css',
})

export class FilaTablaParticipantes implements OnInit  {


  /*------------ DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ------------*/

    @Input() participante!: Participante;
    @Input() compromisoMin!: number;
    @Input() tipoCompromisoMin!: "horas" | "tareas";

    @Input() destino!: "Perfil" | "Ficha" | "Tabla" | "Asignar";

  /*----------------------------------------------------------------*/


  /*-------------------- CALCULAR LA ANTIGÜEDAD --------------------*/ 

    // Calcula la antigüedad del participante en años.
    calcularAntiguedad(): number {
        return calcularAntiguedad(this.participante);
    }

  /*----------------------------------------------------------------*/


  /*-------- INICIAR EL COMPONENTE CON SUS MODALES OCULTOS -------- */

    /* En este caso se trata del modal para invitar a un participante y
      del modal para confirmar la eliminación de un participante. De 
      primeras estarán ocultos y sólo se mostrarán si se pulsa el botón 
      de invitar participante o uno de los botones de eliminar participante,
      en el modo admin.
    */   
    mostrarInvitacionModal: boolean = false;
    mostrarEliminarModal: boolean = false;

  /*----------------------------------------------------------------*/


  /*--------- LÓGICA DEL BOTÓN HACER/QUITAR ADMINISTRADOR --------- */

    /* Es la lógica necesaria para hacer interactivo ese botón, pero
      solo de forma estática. También habrá que meterle lógica para
      que cambie la información del participante en la BBDD. 
    */
    // Estado de administrador de cada usuario
    // true = Es administrador
    // false = No es administrador

    // Cambiar el estado de administrador de un usuario
    // Estado interno del administrador
      esAdministrador: boolean = false;

    /* Revisa al cargar la página si el participante que le hemos pasado
      es administrador o no*/
      ngOnInit(): void {
          this.esAdministrador = this.participante.rolInterno === "Administrador/a";
      }

      // Cambiar el estado de administrador del participante
      cambiarAdmin(): void {
          this.esAdministrador = !this.esAdministrador;
          this.participante.rolInterno = this.esAdministrador ? "Administrador/a" : "Usuario/a";
      }

  /*----------------------------------------------------------------*/


  /*----------------- LÓGICA DEL BOTÓN VER FICHA ------------------ */

    constructor(private router: Router) {}

    verFichaParticipante(): void {
        this.router.navigate(
            ['/admin/participantes', this.participante.id],
            {
                state: { participante: this.participante, compromisoMin: this.compromisoMin, tipoCompromisoMin: this.tipoCompromisoMin }
            }
        );
    }
    
  /*----------------------------------------------------------------*/

}
