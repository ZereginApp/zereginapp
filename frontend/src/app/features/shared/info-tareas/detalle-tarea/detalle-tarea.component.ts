import { Component } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { Location } from '@angular/common';

import { Participante, calcularAntiguedad } from '../../../../models/participante.model';
import { Tarea } from '../../../../models/tarea.model';
import { CalendarioService } from '../../../../services/calendario/calendario.service';

@Component({
  selector: 'app-detalle-tarea',
  standalone: false,
  templateUrl: './detalle-tarea.component.html',
  styleUrl: './detalle-tarea.component.css',
})


export class DetalleTarea {

  /*-------- INICIAR EL COMPONENTE CON SUS MODALES OCULTOS -------- */
  /* En este caso se trata del modal para desvincular una tarea. De 
     primeras estará oculto y sólo se mostrará si se pulsa el botón
     de desasignar una tarea o cancelar la lista de espera, en el modo
     admin.
  */
  mostrarDesvincularModal: boolean = false;
  mostrarAsignarPersonaModal: boolean = false;
  mostrarCancelarReactivarModal: boolean = false;
  mostrarAnotarModal: boolean = false;
  /*----------------------------------------------------------------*/


  /*------------------- LÓGICA DEL USUARIO/ADMIN ------------------- */
  /* Este componente muestra los detalles de una tarea. 
     Podrán acceder a él tanto usuarios como administradores
     Pero el usuario podrá entrar solo a ver los detalles y anotarse,
     mientras que el administrador podrá anotarse y gestionar las
     personas a las que se asigna la tarea
     Es decir, dependiendo de si se entra desde el modo usuario o
     desde el modo admin, se mostrará contenido distinto
  */
  modo: string = '';

  constructor(private route: ActivatedRoute, private location: Location, public calendarioService: CalendarioService) {
    this.modo = this.route.snapshot.data['modo'];
  }
  /*----------------------------------------------------------------*/


  /*------------- LÓGICA PARA RECIBIR UN OBJETO TAREA ------------- */

  tarea!: Tarea;

  ngOnInit(): void {

    // Recuperar la tarea recibida mediante la navegación
    this.tarea = history.state.tarea;

  }

  /*----------------------------------------------------------------*/


  /*------------------- LÓGICA DEL BOTÓN VOLVER ------------------- */

  // Método para regresar al componente anterior
  volverAtras(): void {
    this.location.back();
  }

  /*----------------------------------------------------------------*/


  /*------ LÓGICA PARA PRIORIZAR PARTICIPANTES EN LISTA DE ESPERA ----- */

    /* Controla, de todas las tareas en las que la persona usuaria
      esté en lista de espera, en cuales se ha pulsado el botón de
      priorizar turno.
    */
    // ID del participante que ocupa el primer puesto de la lista de espera.
    participantePriorizado: string | null = null;

    priorizarTurno(indice: number): void {

        // Recuperamos la inscripción correspondiente al índice recibido.
        const inscripcion = this.inscripciones[indice];

        // Comprobamos que la inscripción existe y pertenece a esta tarea.
        if (
            !inscripcion ||
            inscripcion[1] !== this.tarea.id ||
            inscripcion[2] !== 'EN ESPERA'
        ) {
            return;
        }

        // Guardamos el ID del participante priorizado.
        this.participantePriorizado = inscripcion[0];

        // Buscamos la primera inscripción en espera de esta tarea.
        const primerIndiceEspera = this.inscripciones.findIndex(inscripcion =>
            inscripcion[1] === this.tarea.id &&
            inscripcion[2] === 'EN ESPERA'
        );

        // Buscamos la posición actual de la inscripción seleccionada.
        const indiceActual = this.inscripciones.indexOf(inscripcion);

        // Movemos la inscripción seleccionada al primer puesto de la lista de espera.
        if (indiceActual !== primerIndiceEspera) {

            this.inscripciones.splice(indiceActual, 1);

            this.inscripciones.splice(primerIndiceEspera, 0, inscripcion);

        }

    }

  /*------------------------------------------------------------------*/


  /*----------- LÓGICA DE PARTICIPANTES E INSCRIPCIONES ------------ */

  // Referencia a la función del modelo que calcula la antigüedad.
  calcularAntiguedad = calcularAntiguedad;

  // Calculamos el número de participantes confirmados para esta tarea.
  get numeroConfirmados(): number {
    return this.inscripciones.filter(inscripcion =>
      inscripcion[1] === this.tarea.id &&
      inscripcion[2] === 'CONFIRMADO'
    ).length;
  }

  // Calculamos el número de participantes que están en lista de espera.
  get numeroEnEspera(): number {
    return this.inscripciones.filter(inscripcion =>
      inscripcion[1] === this.tarea.id &&
      inscripcion[2] === 'EN ESPERA'
    ).length;
  }

  // Calculamos las plazas que quedan libres para esta tarea.
  get plazasVacantes(): number[] {
    const libres = Math.max(0, this.tarea.plazasMaximas - this.numeroConfirmados);

    return Array.from({ length: libres }, (_, i) => i);
  }

  /*----------------------------------------------------------------*/


  /*---------- LISTA DE PARTICIPANTES PARA COMPROBACIONES --------- */
    participantes: Participante[] = [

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
        id: 'BST-P-0008',
        nombre: 'Iñaki',
        apellidos: 'Fernández Aguirre',
        categoria: 'Blusa',
        email: 'inaki.fernandez@basatiak.eus',
        telefono: '611234508',
        fechaAlta: new Date(2018, 0, 1),
        avatar: 4,
        cuadrilla: 'Basatiak',
        rolInterno: 'Usuario/a',
        estadoCuenta: 'Cuenta activa',
        cuota: 'Al corriente',
        tareas: 1,
        numHorasCompromiso: 3
      },

      {
        id: 'BST-P-0009',
        nombre: 'Nerea',
        apellidos: 'Martínez Salazar',
        categoria: 'Neska',
        email: 'nerea.martinez@basatiak.eus',
        telefono: '611234509',
        fechaAlta: new Date(2019, 0, 1),
        avatar: 6,
        cuadrilla: 'Basatiak',
        rolInterno: 'Administrador/a',
        estadoCuenta: 'Cuenta activa',
        cuota: 'Al corriente',
        tareas: 1,
        numHorasCompromiso: 3
      },

      {
        id: 'BST-P-0010',
        nombre: 'Unai',
        apellidos: 'López Etxeberria',
        categoria: 'Blusa',
        email: 'unai.lopez@basatiak.eus',
        telefono: '611234510',
        fechaAlta: new Date(2020, 0, 1),
        avatar: 7,
        cuadrilla: 'Basatiak',
        rolInterno: 'Usuario/a',
        estadoCuenta: 'Cuenta activa',
        cuota: 'Al corriente',
        tareas: 1,
        numHorasCompromiso: 3
      },

      {
        id: 'BST-P-0011',
        nombre: 'Ainhoa',
        apellidos: 'Ruiz Mendia',
        categoria: 'Neska',
        email: 'ainhoa.ruiz@basatiak.eus',
        telefono: '611234511',
        fechaAlta: new Date(2023, 0, 1),
        avatar: 8,
        cuadrilla: 'Basatiak',
        rolInterno: 'Usuario/a',
        estadoCuenta: 'Restablecer contraseña',
        cuota: 'Al corriente',
        tareas: 1,
        numHorasCompromiso: 3
      },

      {
        id: 'BST-P-0012',
        nombre: 'Gorka',
        apellidos: 'Sáez Arrieta',
        categoria: 'Blusa',
        email: 'gorka.saez@basatiak.eus',
        telefono: '611234512',
        fechaAlta: new Date(2024, 0, 1),
        avatar: 9,
        cuadrilla: 'Basatiak',
        rolInterno: 'Usuario/a',
        estadoCuenta: 'Cuenta activa',
        cuota: 'Al corriente',
        tareas: 1,
        numHorasCompromiso: 3
      },

      {
        id: 'BST-P-0013',
        nombre: 'Miren',
        apellidos: 'González Otxoa',
        categoria: 'Neska',
        email: 'miren.gonzalez@basatiak.eus',
        telefono: '611234513',
        fechaAlta: new Date(2020, 0, 1),
        avatar: 10,
        cuadrilla: 'Basatiak',
        rolInterno: 'Usuario/a',
        estadoCuenta: 'Cuenta activa',
        cuota: 'Al corriente',
        tareas: 1,
        numHorasCompromiso: 4
      },

      {
        id: 'BST-P-0014',
        nombre: 'Ander',
        apellidos: 'Pérez Zubia',
        categoria: 'Blusa',
        email: 'ander.perez@basatiak.eus',
        telefono: '611234514',
        fechaAlta: new Date(2021, 0, 1),
        avatar: 11,
        cuadrilla: 'Basatiak',
        rolInterno: 'Usuario/a',
        estadoCuenta: 'Restablecer contraseña',
        cuota: 'Al corriente',
        tareas: 1,
        numHorasCompromiso: 4
      },

      {
        id: 'BST-P-0015',
        nombre: 'Oihane',
        apellidos: 'Alonso Mendizabal',
        categoria: 'Neska',
        email: 'oihane.alonso@basatiak.eus',
        telefono: '611234515',
        fechaAlta: new Date(2019, 0, 1),
        avatar: 12,
        cuadrilla: 'Basatiak',
        rolInterno: 'Administrador/a',
        estadoCuenta: 'Cuenta activa',
        cuota: 'Al corriente',
        tareas: 1,
        numHorasCompromiso: 4
      },

      {
        id: 'BST-P-0016',
        nombre: 'Eneko',
        apellidos: 'Sánchez Urrutia',
        categoria: 'Blusa',
        email: 'eneko.sanchez@basatiak.eus',
        telefono: '611234516',
        fechaAlta: new Date(2022, 0, 1),
        avatar: 13,
        cuadrilla: 'Basatiak',
        rolInterno: 'Usuario/a',
        estadoCuenta: 'Cuenta activa',
        cuota: 'Al corriente',
        tareas: 1,
        numHorasCompromiso: 4
      },

      {
        id: 'BST-P-0017',
        nombre: 'Irati',
        apellidos: 'Díaz Aranburu',
        categoria: 'Neska',
        email: 'irati.diaz@basatiak.eus',
        telefono: '611234517',
        fechaAlta: new Date(2023, 0, 1),
        avatar: 14,
        cuadrilla: 'Basatiak',
        rolInterno: 'Usuario/a',
        estadoCuenta: 'Cuenta activa',
        cuota: 'Al corriente',
        tareas: 1,
        numHorasCompromiso: 4
      },

      {
        id: 'BST-P-0018',
        nombre: 'Iker',
        apellidos: 'Moreno Eguía',
        categoria: 'Blusa',
        email: 'iker.moreno@basatiak.eus',
        telefono: '611234518',
        fechaAlta: new Date(2024, 0, 1),
        avatar: 15,
        cuadrilla: 'Basatiak',
        rolInterno: 'Usuario/a',
        estadoCuenta: 'Restablecer contraseña',
        cuota: 'Al corriente',
        tareas: 1,
        numHorasCompromiso: 4
      },

      {
        id: 'BST-P-0019',
        nombre: 'June',
        apellidos: 'Castro Larrañaga',
        categoria: 'Neska',
        email: 'june.castro@basatiak.eus',
        telefono: '611234519',
        fechaAlta: new Date(2022, 0, 1),
        avatar: 16,
        cuadrilla: 'Basatiak',
        rolInterno: 'Usuario/a',
        estadoCuenta: 'Cuenta activa',
        cuota: 'Al corriente',
        tareas: 0,
        numHorasCompromiso: 0
      },

      {
        id: 'BST-P-0020',
        nombre: 'Asier',
        apellidos: 'García Etxebarria',
        categoria: 'Blusa',
        email: 'asier.garcia@basatiak.eus',
        telefono: '611234520',
        fechaAlta: new Date(2023, 0, 1),
        avatar: 17,
        cuadrilla: 'Basatiak',
        rolInterno: 'Usuario/a',
        estadoCuenta: 'Cuenta activa',
        cuota: 'Al corriente',
        tareas: 0,
        numHorasCompromiso: 0
      },

      {
        id: 'BST-P-0021',
        nombre: 'Garazi',
        apellidos: 'Molina Olarte',
        categoria: 'Neska',
        email: 'garazi.molina@basatiak.eus',
        telefono: '611234521',
        fechaAlta: new Date(2024, 0, 1),
        avatar: 18,
        cuadrilla: 'Basatiak',
        rolInterno: 'Usuario/a',
        estadoCuenta: 'Cuenta activa',
        cuota: 'Al corriente',
        tareas: 0,
        numHorasCompromiso: 0
      },

      {
        id: 'BST-P-0022',
        nombre: 'Roberto',
        apellidos: 'Martín Etxaniz',
        categoria: 'Blusa',
        email: 'roberto.martin@basatiak.eus',
        telefono: '611234522',
        fechaAlta: new Date(2017, 0, 1),
        avatar: 19,
        cuadrilla: 'Basatiak',
        rolInterno: 'Administrador/a',
        estadoCuenta: 'Cuenta activa',
        cuota: 'Al corriente',
        tareas: 1,
        numHorasCompromiso: 3
      }

  ];

  /*----------------------------------------------------------------*/


  /*---------- LISTA DE INSCRIPCCIONES PARA COMPROBACIONES --------- */
    inscripciones = [

        // TAREA 0001 - Montaje de escenario
        // 2 confirmados, 0 en espera
        ['BST-P-0008', 'BST-T-0001', 'CONFIRMADO'],
        ['BST-P-0009', 'BST-T-0001', 'CONFIRMADO'],

        // TAREA 0002 - Seguridad en bajada de cuadrillas
        // 0 confirmados, 0 en espera

        // TAREA 0003 - Coordinación txaranga kalejira
        // 3 confirmados, 0 en espera
        ['BST-P-0003', 'BST-T-0003', 'CONFIRMADO'],
        ['BST-P-0001', 'BST-T-0003', 'CONFIRMADO'],
        ['BST-P-0002', 'BST-T-0003', 'CONFIRMADO'],

        // TAREA 0004 - Reparto de bebida en txosna
        // 4 confirmados, 0 en espera
        ['BST-P-0001', 'BST-T-0004', 'CONFIRMADO'],
        ['BST-P-0010', 'BST-T-0004', 'CONFIRMADO'],
        ['BST-P-0011', 'BST-T-0004', 'CONFIRMADO'],
        ['BST-P-0012', 'BST-T-0004', 'CONFIRMADO'],

        // TAREA 0005 - Turno nocturno en txosna
        // 6 confirmados, 3 en espera
        ['BST-P-0013', 'BST-T-0005', 'CONFIRMADO'],
        ['BST-P-0014', 'BST-T-0005', 'CONFIRMADO'],
        ['BST-P-0015', 'BST-T-0005', 'CONFIRMADO'],
        ['BST-P-0016', 'BST-T-0005', 'CONFIRMADO'],
        ['BST-P-0017', 'BST-T-0005', 'CONFIRMADO'],
        ['BST-P-0018', 'BST-T-0005', 'CONFIRMADO'],
        ['BST-P-0019', 'BST-T-0005', 'EN ESPERA'],
        ['BST-P-0020', 'BST-T-0005', 'EN ESPERA'],
        ['BST-P-0021', 'BST-T-0005', 'EN ESPERA'],

        // TAREA 0006 - Visita institucional en el ayuntamiento
        // 2 confirmados, 0 en espera
        ['BST-P-0006', 'BST-T-0006', 'CONFIRMADO'],
        ['BST-P-0022', 'BST-T-0006', 'CONFIRMADO'],

        // TAREA 0008 - Turno nocturno en txosna (6 de agosto)
        // 6 confirmados, 3 en espera
        ['BST-P-0013', 'BST-T-0008', 'CONFIRMADO'],
        ['BST-P-0014', 'BST-T-0008', 'CONFIRMADO'],
        ['BST-P-0015', 'BST-T-0008', 'CONFIRMADO'],
        ['BST-P-0016', 'BST-T-0008', 'CONFIRMADO'],
        ['BST-P-0017', 'BST-T-0008', 'CONFIRMADO'],
        ['BST-P-0018', 'BST-T-0008', 'CONFIRMADO'],
        ['BST-P-0001', 'BST-T-0008', 'EN ESPERA'],
        ['BST-P-0020', 'BST-T-0008', 'EN ESPERA'],
        ['BST-P-0021', 'BST-T-0008', 'EN ESPERA'],

        // TAREA 0040 - Turno nocturno en txosna
        // 2 confirmados, 0 en espera
        ['BST-P-0001', 'BST-T-0040', 'CONFIRMADO'],
        ['BST-P-0022', 'BST-T-0040', 'CONFIRMADO']


    ];

  /*----------------------------------------------------------------*/

}