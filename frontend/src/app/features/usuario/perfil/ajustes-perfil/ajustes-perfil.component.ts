
import { Component, Input } from '@angular/core';
import { Participante } from '../../../../models/participante.model';

@Component({
    selector: 'app-ajustes-perfil',
    standalone: false,
    templateUrl: './ajustes-perfil.component.html',
    styleUrl: './ajustes-perfil.component.css',
})

export class AjustesPerfil {

  /*-------- INICIAR EL COMPONENTE CON SUS MODALES OCULTOS -------- */

    // Controla la visibilidad del modal para cambiar la contraseña.
    mostrarCambiarContrasenaModal: boolean = false;

    // Controla la visibilidad del modal para editar el perfil.
    mostrarEditarPerfil: boolean = false;

  /*----------------------------------------------------------------*/
  

  /*---------- DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ---------- */

    @Input() participante!: Participante;

  /*----------------------------------------------------------------*/


  /*----------- LÓGICA DE GUARDAR CAMBIOS EN EL PERFIL ------------ */

    guardarPerfil(participanteActualizado: Participante): void {

        // Actualizar los datos del participante.
        this.participante = { ...participanteActualizado };

        // No cerrar el modal.
        // El mensaje de confirmación se muestra dentro del propio modal.

        // Más adelante aquí se actualizará también en la base de datos.

    }

  /*----------------------------------------------------------------*/

}
