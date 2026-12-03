
import { Component } from '@angular/core';
import { Participante } from '../../../models/participante.model';

// Tipo auxiliar para añadir el número de tareas asignadas
// sin modificar el modelo general de Participante.
type ParticipanteCensado = Participante & {
    tareas: number;
};

@Component({
  selector: 'app-participantes',
  standalone: false,
  templateUrl: './participantes.component.html',
  styleUrl: './participantes.component.css',
})
export class Participantes {

  /*---------- LISTA DE PARTICIPANTES PARA COMPROBACIONES --------- */
    participantes: ParticipanteCensado[] = [

        {
            id: 'BST-P-0003',
            nombre: 'Aitor',
            apellidos: 'Goikoetxea Lasa',
            categoria: 'Blusa',
            email: 'aitor.goikoetxea@basatiak.eus',
            telefono: '657544330',
            fechaAlta: new Date(2022, 0, 1),
            avatar: 3,
            cuadrilla: 'Basatiak',
            rolInterno: 'Administrador/a',
            estadoCuenta: 'Cuenta activa',
            cuota: 'Al corriente',
            tareas: 0,
            numHorasCompromiso: 0
        },

        {
            id: 'BST-P-0004',
            nombre: 'Leire',
            apellidos: 'Uriarte Sáenz',
            categoria: 'Neska',
            email: 'leire.uriarte@basatiak.eus',
            telefono: '698523568',
            fechaAlta: new Date(2024, 0, 1),
            avatar: 5,
            cuadrilla: 'Basatiak',
            rolInterno: 'Usuario/a',
            estadoCuenta: 'Cuenta activa',
            cuota: 'Al corriente',
            tareas: 0,
            numHorasCompromiso: 0
        },

        {
            id: 'BST-P-0005',
            nombre: 'Mikel',
            apellidos: 'Barandiaran López',
            categoria: 'Blusa',
            email: 'mikel.barandiaran@basatiak.eus',
            telefono: '',
            fechaAlta: new Date(2019, 0, 1),
            avatar: 3,
            cuadrilla: 'Basatiak',
            rolInterno: 'Usuario/a',
            estadoCuenta: 'Invitación pendiente',
            cuota: 'Al corriente',
            tareas: 0,
            numHorasCompromiso: 0
        },

        {
            id: 'BST-P-0007',
            nombre: 'Naroa',
            apellidos: 'Etxebarria Agirre',
            categoria: 'Neska',
            email: 'naroa.etxebarria@basatiak.eus',
            telefono: '',
            fechaAlta: new Date(2024, 0, 1),
            avatar: 2,
            cuadrilla: 'Basatiak',
            rolInterno: 'Usuario/a',
            estadoCuenta: 'Invitación pendiente',
            cuota: 'Al corriente',
            tareas: 1,
            numHorasCompromiso: 2
        },

        {
            id: 'BST-P-0002',
            nombre: 'Jon',
            apellidos: 'Armentia Ugarte',
            categoria: 'Blusa',
            email: 'jon.armentia@basatiak.eus',
            telefono: '694357280',
            fechaAlta: new Date(2024, 0, 1),
            avatar: 1,
            cuadrilla: 'Basatiak',
            rolInterno: 'Usuario/a',
            estadoCuenta: 'Restablecer contraseña',
            cuota: 'Al corriente',
            tareas: 1,
            numHorasCompromiso: 3
        },

        {
            id: 'BST-P-0006',
            nombre: 'Maite',
            apellidos: 'Ortiz de Zarate Urrutxua',
            categoria: 'Neska',
            email: 'maite.ortizdezarate@basatiak.eus',
            telefono: '600587446',
            fechaAlta: new Date(2021, 0, 1),
            avatar: 3,
            cuadrilla: 'Basatiak',
            rolInterno: 'Administrador/a',
            estadoCuenta: 'Cuenta activa',
            cuota: 'Al corriente',
            tareas: 1,
            numHorasCompromiso: 3
        },

            {
            id: 'BST-P-0001',
            nombre: 'Ane',
            apellidos: 'García Mendizabal',
            categoria: 'Neska',
            email: 'ane.garcia@basatiak.eus',
            telefono: '652233654',
            fechaAlta: new Date(2020, 0, 1),
            avatar: 2,
            cuadrilla: 'Basatiak',
            rolInterno: 'Usuario/a',
            estadoCuenta: 'Cuenta activa',
            cuota: 'Al corriente',
            tareas: 2,
            numHorasCompromiso: 6
        }

    ];
    /*----------------------------------------------------------------*/
    

    /*-------- INICIAR EL COMPONENTE CON SUS MODALES OCULTOS -------- */

    mostrarInvitacionModal: boolean = false;
    mostrarEliminarModal: boolean = false;

    /*----------------------------------------------------------------*/


    /*------------ LÓGICA PARA EXPORTAR LA TABLA A UN PDF ----------- */

    exportarPDF(): void {

        // LÓGICA ANGULAR:
        // - Obtener los participantes que se desean exportar.
        // - Generar el documento PDF.
        // - Descargar el archivo en el dispositivo.

    }

    /*--------------------------------------------------------------- */

}
