import { Component } from '@angular/core';
import { Output, EventEmitter } from '@angular/core';
import { CalendarioService } from '../../../../../services/calendario/calendario.service';
import { calcularAntiguedad } from '../../../../../models/participante.model';

@Component({
  selector: 'app-invitar-participante-modal',
  standalone: false,
  templateUrl: './invitar-participante-modal.component.html',
  styleUrl: './invitar-participante-modal.component.css',
})

export class InvitarParticipanteModal {

    /*--------------------------- COMUNICACIÓN --------------------------*/

        // Evento para cerrar el modal de invitación.
        @Output() cerrarInvitacion = new EventEmitter<void>();

    /*-------------------------------------------------------------------*/


    /*--------------------- FECHA MÁXIMA DE INGRESO ---------------------*/

        // Fecha máxima permitida para el ingreso de un participante.
        fechaMaximaIngreso: string = '';

        constructor(private calendarioService: CalendarioService) {

            const fechaActual = this.calendarioService.fechaActual;

            // Formato YYYY-MM-DD para el input type="date".
            this.fechaMaximaIngreso = [
                fechaActual.getFullYear(),
                String(fechaActual.getMonth() + 1).padStart(2, '0'),
                String(fechaActual.getDate()).padStart(2, '0')
            ].join('-');

        }

    /*-------------------------------------------------------------------*/


    /*--------------------- RESULTADO DE LA INVITACIÓN ------------------*/

        // Datos del participante que se acaba de invitar.
        nombreInvitado: string = '';
        apellidosInvitado: string = '';
        categoriaInvitado: string = '';
        rolInvitado: string = '';
        fechaAltaInvitado: string = '';
        antiguedadInvitado: number = 0;

        // Controla si se muestra el resultado de la invitación.
        mostrarResultado: boolean = false;

    /*-------------------------------------------------------------------*/


    /*-------------------- VALIDACIÓN DEL FORMULARIO --------------------*/

        // Indica si todos los campos obligatorios del formulario son válidos.
        formularioCompleto: boolean = false;

        // Comprueba si todos los campos del formulario están correctamente rellenados.
        actualizarEstadoFormulario(formulario: HTMLFormElement): void {
            this.formularioCompleto = formulario.checkValidity();
        }

    /*-------------------------------------------------------------------*/


    /*--------------------- GENERACIÓN DE LA INVITACIÓN -----------------*/

        async generarInvitacion(event: Event): Promise<void> {

            event.preventDefault();

            const formulario = event.currentTarget as HTMLFormElement;

            // Comprobar que todos los campos obligatorios son válidos.
            if (!formulario.checkValidity()) {
                formulario.reportValidity();
                return;
            }

            const datos = new FormData(formulario);

            // Recoger la fecha de ingreso.
            const fechaAlta = datos.get('fechaAlta') as string;

            // Comprobar que la fecha no sea posterior a la fecha actual del calendario.
            if (fechaAlta > this.fechaMaximaIngreso) {

                const campoFecha = formulario.elements.namedItem('fechaAlta') as HTMLInputElement;

                campoFecha.setCustomValidity(
                    'La fecha de ingreso no puede ser posterior a la fecha actual.'
                );

                campoFecha.reportValidity();
                campoFecha.setCustomValidity('');

                return;
            }

            // Recoger los datos introducidos por el administrador.
            this.nombreInvitado = datos.get('nombre') as string;
            this.apellidosInvitado = datos.get('apellidos') as string;
            this.categoriaInvitado = datos.get('categoria') as string;
            this.rolInvitado = datos.get('rol') as string;
            this.fechaAltaInvitado = fechaAlta;

            // Calcular la antigüedad tomando como referencia la fecha actual del calendario.
            this.antiguedadInvitado = calcularAntiguedad(
                { fechaAlta: this.fechaAltaInvitado },
                this.calendarioService.fechaActual
            );

            // TODO: Generar el código de invitación y crear al participante en la BBDD.

            // Cuando todo haya terminado, mostramos la ventana con el token.
            this.mostrarResultado = true;

        }

    /*-------------------------------------------------------------------*/

}
