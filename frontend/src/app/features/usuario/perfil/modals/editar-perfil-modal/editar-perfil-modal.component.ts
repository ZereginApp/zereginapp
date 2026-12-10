import { Component, EventEmitter, Input, OnChanges, Output, SimpleChanges } from '@angular/core';
import { Participante } from '../../../../../models/participante.model';

@Component({
    selector: 'app-editar-perfil-modal',
    standalone: false,
    templateUrl: './editar-perfil-modal.component.html',
    styleUrl: './editar-perfil-modal.component.css',
})

export class EditarPerfilModal implements OnChanges {

  /*---------- DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ---------- */

    @Input() modo: 'usuario' | 'admin' = 'usuario';
    @Input() participante!: Participante;

  /*----------------------------------------------------------------*/  


  /*----------------- LÓGICA DEL BOTÓN DE GUARDAR ----------------- */  
    // Evento que envía los datos modificados al componente padre.
    @Output() guardar = new EventEmitter<Participante>();
  /*----------------------------------------------------------------*/  


  /*------------------ LÓGICA DEL BOTÓN DE CERRAR ------------------ */
    // Evento para cerrar el modal desde el componente padre.
    @Output() cerrarEditarPerfil = new EventEmitter<void>();
  /*----------------------------------------------------------------*/ 


  /*------------------- DECLARACIÓN DE VARIABLES ------------------ */

    // Controla la visibilidad del mensaje de confirmación.
    mostrarResultado = false;

  /*----------------------------------------------------------------*/ 


  /*--------------- INICIALIZACIÓN DEL PARTICIPANTE --------------- */

    // Copia del participante para no modificar directamente el objeto original.
    participanteEditado!: Participante;

    ngOnChanges(changes: SimpleChanges): void {

        if (changes['participante'] && this.participante) {

            this.participanteEditado = { ...this.participante };

            this.avatarSeleccionado = this.participante.avatar;

        }

    }

  /*----------------------------------------------------------------*/ 


  /*--------------------- SELECCIÓN DE AVATAR --------------------- */

    // Avatares disponibles para seleccionar.
    avataresDisponibles: number[] = [1, 2, 3, 4, 5, 6, 7];

    avatarSeleccionado?: number;

    seleccionarAvatar(avatar: number): void {

        this.avatarSeleccionado = avatar;

        this.mostrarResultado = false;

    }

  /*----------------------------------------------------------------*/ 


  /*------------- CONVERSIÓN DE FECHA PARA INPUT DATE ------------- */

    obtenerFechaInput(fecha: Date | string): string {

        if (!fecha) return '';

        const fechaConvertida = fecha instanceof Date
            ? fecha
            : new Date(fecha);

        const anyo = fechaConvertida.getFullYear();
        const mes = String(fechaConvertida.getMonth() + 1).padStart(2, '0');
        const dia = String(fechaConvertida.getDate()).padStart(2, '0');

        return `${anyo}-${mes}-${dia}`;

    }

  /*----------------------------------------------------------------*/ 


  /*-------- OCULTAR MENSAJE RESULTADO AL MODIFICAR DATOS --------- */

    reiniciarResultado(): void {

        this.mostrarResultado = false;

    }

  /*----------------------------------------------------------------*/ 


  /*---------------------- GUARDAR CAMBIOS ------------------------ */

    guardarCambios(event: Event): void {

        event.preventDefault();

        const formulario = event.currentTarget as HTMLFormElement;

        // Comprobar que todos los campos obligatorios son válidos.
        if (!formulario.checkValidity()) {

            formulario.reportValidity();

            return;

        }

        // Recopilar los datos introducidos en el formulario.
        const datos = new FormData(formulario);

        // Crear un nuevo participante con los datos modificados.
        const participanteActualizado: Participante = {

            ...this.participante,

            nombre: (datos.get('nombre') as string).trim(),

            apellidos: (datos.get('apellidos') as string).trim(),

            email: (datos.get('email') as string).trim(),

            telefono: (datos.get('telefono') as string).trim(),

        };

  /*----------------------------------------------------------------*/ 


  /*---------- DATOS QUE MODIFICA SOLO EL ADMINISTRADOR ----------- */

        if (this.modo === 'admin') {

            participanteActualizado.categoria =
                datos.get('categoria') as Participante['categoria'];

            participanteActualizado.fechaAlta =
                new Date(`${datos.get('fechaAlta')}T00:00:00`);

            participanteActualizado.rolInterno =
                datos.get('rolInterno') as Participante['rolInterno'];

            participanteActualizado.cuota =
                datos.get('cuota') as Participante['cuota'];

        }

  /*----------------------------------------------------------------*/ 


  /*--------------- AVATAR QUE MODIFICA EL USUARIO ---------------- */

        if (this.modo === 'usuario' && this.avatarSeleccionado !== undefined) {

            participanteActualizado.avatar = this.avatarSeleccionado;

        }

  /*----------------------------------------------------------------*/ 


  /*---------- MOSTRAR RESULTADO Y ENVIAR DATOS AL PADRE ---------- */

        this.mostrarResultado = true;

        this.guardar.emit(participanteActualizado);

    }

  /*----------------------------------------------------------------*/ 


  /*------------------------- CERRAR MODAL ------------------------ */

    cerrarModal(): void {

        this.cerrarEditarPerfil.emit();

    }

  /*----------------------------------------------------------------*/ 

}
