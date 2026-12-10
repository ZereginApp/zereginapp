import { Component } from '@angular/core';
import { Participante } from '../../../models/participante.model';
import { Tarea } from '../../../models/tarea.model';
import { AccionHistorial } from '../../../models/accion-historial.model';

@Component({
    selector: 'app-historial',
    standalone: false,
    templateUrl: './historial.component.html',
    styleUrl: './historial.component.css',
})

export class Historial {

  /*--------------- LÓGICA DE LA PAGINACIÓN DE TABLA --------------- */

    // Número de registros que se mostrarán por página.
    registrosPorPagina: number = 15;

    // Página seleccionada actualmente.
    paginaActual: number = 1;

    // REGISTROS DE LA PÁGINA ACTUAL

    get accionesPagina(): AccionHistorial[] {

        // Calcular desde qué posición del array debemos empezar.
        const inicio = (this.paginaActual - 1) * this.registrosPorPagina;

        // Obtener únicamente los registros correspondientes a la página.
        return this.accionesOrdenadas.slice(
            inicio,
            inicio + this.registrosPorPagina
        );

    }

    // CAMBIAR DE PÁGINA

    cambiarPagina(pagina: number): void {

        this.paginaActual = pagina;

    }

  /*----------------------------------------------------------------*/


  /*----------- LÓGICA DE ORDEN CRONOLÓGICO DE LA TABLA ----------- */

    // Devuelve una copia del historial ordenada desde la acción
    // más reciente hasta la más antigua.
    //
    // No modifica el array original de accionesHistorial.

    get accionesOrdenadas(): AccionHistorial[] {

        return [...this.accionesHistorial].sort(
            (a, b) => b.fechaHora.getTime() - a.fechaHora.getTime()
        );

    }

  /*----------------------------------------------------------------*/


  /*---------------------- DATOS DE PRUEBA ------------------------ */


    // HISTORIAL DE ACCIONES ADMINISTRATIVAS 

    accionesHistorial: AccionHistorial[] = [

        // =====================================================
        // REGISTRO 0001 - Alta administrativa en T0005
        // =====================================================
        // P0007 aparece actualmente confirmado en T0005.
        // Su inscripción fue realizada por administración.

        {
            id: 'BST-H-0001',
            administradorId: 'BST-P-0006',
            tipoAccion: 'anadir',
            participantesAfectadosIds: ['BST-P-0007'],
            tareaId: 'BST-T-0005',
            tareaDestinoId: null,
            tareasAfectadasIds: [],
            motivo: 'Inscripción realizada por administración para garantizar la cobertura del turno nocturno.',
            fechaHora: new Date(2026, 7, 2, 16, 10)
        },

        // =====================================================
        // REGISTRO 0002 - Alta administrativa en T0008
        // =====================================================
        // P0013 aparece actualmente confirmado en T0008.
        // Su inscripción fue realizada por administración.

        {
            id: 'BST-H-0002',
            administradorId: 'BST-P-0009',
            tipoAccion: 'anadir',
            participantesAfectadosIds: ['BST-P-0013'],
            tareaId: 'BST-T-0008',
            tareaDestinoId: null,
            tareasAfectadasIds: [],
            motivo: 'Inscripción administrativa para completar el equipo del turno nocturno.',
            fechaHora: new Date(2026, 7, 3, 11, 25)
        },

        // =====================================================
        // REGISTRO 0003 - Movimiento de T0005 a T0004
        // =====================================================
        // P0010 ya no aparece en T0005 y sí aparece en T0004.
        // El administrador lo trasladó a una tarea con más disponibilidad.

        {
            id: 'BST-H-0003',
            administradorId: 'BST-P-0015',
            tipoAccion: 'mover',
            participantesAfectadosIds: ['BST-P-0010'],
            tareaId: 'BST-T-0005',
            tareaDestinoId: 'BST-T-0004',
            tareasAfectadasIds: [],
            motivo: 'Reorganización de las inscripciones para equilibrar la ocupación de las tareas.',
            fechaHora: new Date(2026, 7, 3, 12, 15)
        },

        // =====================================================
        // REGISTRO 0004 - Baja administrativa de inscripción
        // =====================================================
        // P0019 ya no aparece inscrito actualmente en T0005.
        // El administrador gestionó su baja de esa tarea.

        {
            id: 'BST-H-0004',
            administradorId: 'BST-P-0006',
            tipoAccion: 'baja',
            participantesAfectadosIds: ['BST-P-0019'],
            tareaId: 'BST-T-0005',
            tareaDestinoId: null,
            tareasAfectadasIds: [],
            motivo: 'Baja de la inscripción a petición del participante.',
            fechaHora: new Date(2026, 7, 4, 9, 15)
        },

        // =====================================================
        // REGISTRO 0005 - Cancelación de T0006
        // =====================================================
        // T0006 está actualmente CANCELADA.
        // Afecta a las dos personas que aparecen inscritas:
        // P0006 y P0022.
        // Se registra una única acción conjunta de cancelación.

        {
            id: 'BST-H-0005',
            administradorId: 'BST-P-0022',
            tipoAccion: 'cancelar_tarea',
            participantesAfectadosIds: [
                'BST-P-0006',
                'BST-P-0022'
            ],
            tareaId: 'BST-T-0006',
            tareaDestinoId: null,
            tareasAfectadasIds: [],
            motivo: 'Cancelación de la visita institucional por cambios en la planificación del programa de fiestas. Se informa a las personas inscritas.',
            fechaHora: new Date(2026, 7, 4, 11, 30)
        },

        // =====================================================
        // REGISTRO 0006 - Baja de un participante de Basatiak
        // =====================================================
        // P0021 deja de pertenecer a la asociación.
        // No tiene inscripciones activas en las tareas del listado,
        // por lo que no hay tareas adicionales que cancelar.

        {
            id: 'BST-H-0006',
            administradorId: 'BST-P-0006',
            tipoAccion: 'baja_miembro',
            participantesAfectadosIds: ['BST-P-0021'],
            tareaId: null,
            tareaDestinoId: null,
            tareasAfectadasIds: [],
            motivo: 'Baja voluntaria del participante de la asociación.',
            fechaHora: new Date(2026, 7, 4, 16, 45)
        }

    ];

    // LISTA DE PARTICIPANTES PARA COMPROBACIONES 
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

    /* Lista de tareas programadas de la persona participante. En realidad esto habrá que 
     extraerlo de la BBDD y no debería estar aquí */
    tareas: Tarea[] = [
      {
        id: "BST-T-0000",
        nombre: "Asamblea informativa e instrucciones",
        descripcionCorta: "Instrucciones y normas de seguridad para voluntarios",
        descripcionLarga: 
        ` ● Se trata de una quedada para dar la bienvenida a los miembros nuevos y que nos conozcamos todos.
          ● Alguien de la Junta Directiva explicará a todos los participantes la forma de organización durante las fiestas
          ● Se hará también una presentación de todas las tareas planificadas y se explicarán los requisitos de cada una y cómo llevarla a cabo. 
        `,
        categoria: "Asamblea",
        imagen: 0,
        fecha: new Date(2026, 7, 4),
        horaInicio: "11:00",
        horaFin: "12:00",
        ubicacion: "Local de Basatiak",
        instrucciones: 
        ` ● El horario de quedada es 15 minutos antes del inicio del evento
          ● Se solicita asistencia de todos los miembros de la cuadrilla
        `,
        plazasOcupadas: 0,
        plazasMinimas: 2,
        plazasMaximas: 28,
        estado: "FINALIZADA",
        responsable: "BST-P-0022",
        antiguedad_min: 0,
        requisito_categoria: "Blusa/Neska",
        plazoInscripcion: new Date(2026, 7, 2, 18, 30),
        plazoDesinscripcion: new Date(2026, 7, 3, 12, 0),
        listaEsperaPosible: false,
        listaEspera: 0
      },
      {
        id: "BST-T-0001",
        nombre: "Montaje de escenario",
        descripcionCorta: "Montaje de la estructura central y equipos de sonido",
        descripcionLarga: 
        ` ● Montaje de un escenario de tamaño mediano y de la electrónica de sonido.
          ● El montaje lo hará personal cualificado en montajes y electricidad.
          ● Te encargarás de asistir al personal, ayudando en las tareas que sean necesarias y facilitando el material necesario.            
          ● En el turno habrá una persona veterana encargada de verificar el correcto montaje y dar las instrucciones adecuadas.
        `,
        categoria: "Infraestructuras y sonido",
        imagen: 1,
        fecha: new Date(2026, 7, 5),
        horaInicio: "10:00",
        horaFin: "12:30",
        ubicacion: "Carpa de Basatiak - Plaza del Machete",
        instrucciones: 
        ` ● Acudir con ropa cómoda. En el lugar del montaje se te facilitarán equipos de protección individual
          ● El horario de quedada es 15 minutos antes del inicio del evento
          ● La persona encargada repartirá el trabajo según asistencia
        `,
        plazasOcupadas: 2,
        plazasMinimas: 2,
        plazasMaximas: 4,
        estado: "DISPONIBLE",
        responsable: "",
        antiguedad_min: 5,
        requisito_categoria: "Blusa/Neska",
        plazoInscripcion: new Date(2026, 7, 3, 18, 30),
        plazoDesinscripcion: new Date(2026, 7, 4, 22, 0),
        listaEsperaPosible: true,
        listaEspera: 0
      },

      {
        id: "BST-T-0002",
        nombre: "Seguridad en bajada de cuadrillas",
        descripcionCorta: "Despejar el camino y controlar que la gente no lo invada",
        descripcionLarga: 
        ` ● Escolta la comitiva de la cuadrilla a lo largo del recorrido.
          ● Te encargarás de mantener el recorrido despejado y controlar que la gente no lo invada allí donde vaya a pasar la cuadrilla
          ● Se asignarán zonas a cada participante, para un reparto más eficiente
          ● Se te facilitará un silbato y un banderín
        `,
        categoria: "Seguridad",
        imagen: 4,
        fecha: new Date(2026, 7, 5),
        horaInicio: "13:00",
        horaFin: "15:00",
        ubicacion: "Carpa de Basatiak - Plaza del Machete",
        instrucciones: 
        ` ● Acudir con blusa o neska reglamentaria limpia y pañuelo al punto de encuentro
          ● El horario de quedada es 15 minutos antes del inicio del evento
          ● La persona encargada repartirá las zonas según asistencia  
        `,
        plazasOcupadas: 0,
        plazasMinimas: 2,
        plazasMaximas: 5,
        estado: "DISPONIBLE",
        responsable: "BST-P-0007",
        antiguedad_min: 4,
        requisito_categoria: "Blusa/Neska",
        plazoInscripcion: new Date(2026, 7, 3, 18, 30),
        plazoDesinscripcion: new Date(2026, 7, 4, 22, 0),
        listaEsperaPosible: true,
        listaEspera: 0
      },

      {
        id: "BST-T-0003",
        nombre: "Coordinación txaranga kalejira",
        descripcionCorta: "Recorrido por el Casco Viejo con txaranga",
        descripcionLarga: 
        ` ● Recepción a los miembros de la txaranga y guía a lo largo del casco viejo.
          ● Algunos miembros se encargarán de guiar a la txaranga y otros de despejar el recorrido.
          ● En el turno habrá una persona veterana que asignará el reparto de trabajo.
          ● Se te facilitará un silbato y un banderín
        `,
        categoria: "Música y espectáculos",
        imagen: 3,
        fecha: new Date(2026, 7, 5),
        horaInicio: "12:00",
        horaFin: "14:00",
        ubicacion: "Carpa de Basatiak - Plaza del Machete",
        instrucciones: 
        ` ● Acudir con blusa o neska reglamentaria limpia y pañuelo al punto de encuentro
          ● El horario de quedada es 15 minutos antes del inicio del evento
          ● La persona encargada repartirá el trabajo según asistencia
        `,
        plazasOcupadas: 3,
        plazasMinimas: 2,
        plazasMaximas: 5,
        estado: "CONFIRMADA",
        responsable: "",
        antiguedad_min: 2,
        requisito_categoria: "Blusa/Neska",
        plazoInscripcion: new Date(2026, 7, 3, 18, 30),
        plazoDesinscripcion: new Date(2026, 7, 4, 22, 0),
        listaEsperaPosible: true,
        listaEspera: 0
      },

      {
        id: "BST-T-0004",
        nombre: "Reparto de bebida en txosna",
        descripcionCorta: "Servicio de tardeo y reposición",
        descripcionLarga: 
        ` ● Apoyo en la txosna de Basatiak durante el turno asignado.
          ● Te encargarás del reparto de bebidas, reposición y mantenimiento básico del orden en la zona de servicio.
          ● En el turno habrá una persona veterana encargada del control del dinero.
        `,
        categoria: "Servicio de bebidas",
        imagen: 5,
        fecha: new Date(2026, 7, 5),
        horaInicio: "18:00",
        horaFin: "21:30",
        ubicacion: "Txosna de Basatiak",
        instrucciones: 
        ` ● Acudir con blusa o neska reglamentaria limpia y pañuelo al punto de encuentro
          ● El horario de quedada es 15 minutos antes del inicio del evento
          ● La persona encargada repartirá el trabajo según asistencia
        `,
        plazasOcupadas: 4,
        plazasMinimas: 2,
        plazasMaximas: 6,
        estado: "DISPONIBLE",
        responsable: "BST-P-0004",
        antiguedad_min: 2,
        requisito_categoria: "Blusa/Neska",
        plazoInscripcion: new Date(2026, 7, 3, 18, 30),
        plazoDesinscripcion: new Date(2026, 7, 4, 22, 0),
        listaEsperaPosible: true,
        listaEspera: 0
      },

      {
        id: "BST-T-0005",
        nombre: "Turno nocturno en txosna",
        descripcionCorta: "Atención barra de madrugada",
        descripcionLarga: 
        ` ● Apoyo en la txosna de Basatiak durante el turno asignado.
          ● Te encargarás del reparto de bebidas, reposición y mantenimiento básico del orden en la zona de servicio.
          ● En el turno habrá una persona veterana encargada del control del dinero.
        `,
        categoria: "Servicio de bebidas",
        imagen: 6,
        fecha: new Date(2026, 7, 5),
        horaInicio: "23:00",
        horaFin: "03:00",
        ubicacion: "Txosna de Basatiak",
        instrucciones: 
        ` ● Acudir con blusa o neska reglamentaria limpia y pañuelo al punto de encuentro
          ● El horario de quedada es 15 minutos antes del inicio del evento
          ● La persona encargada repartirá el trabajo según asistencia
        `,
        plazasOcupadas: 6,
        plazasMinimas: 2,
        plazasMaximas: 6,
        estado: "COMPLETA",
        responsable: "BST-P-0015",
        antiguedad_min: 2,
        requisito_categoria: "Blusa/Neska",
        plazoInscripcion: new Date(2026, 7, 3, 18, 30),
        plazoDesinscripcion: new Date(2026, 7, 4, 22, 0),
        listaEsperaPosible: true,
        listaEspera: 3
      },

      {
        id: "BST-T-0006",
        nombre: "Visita institucional en el ayuntamiento",
        descripcionCorta: "Recepción de la alcaldesa y lunch",
        descripcionLarga: 
        ` ● A esta tarea asistirán dos miembros de la Junta Directiva. 
          ● Se encargarán de trasladar a la alcaldesa información sobre las actividades de la cuadrilla
          ● No se permite la inscripción de nadie que no pertenezca a la Junta.
        `,
        categoria: "Visitas institucionales",
        imagen: 7,
        fecha: new Date(2026, 7, 5),
        horaInicio: "11:00",
        horaFin: "14:00",
        ubicacion: "Ayuntamiento",
        instrucciones: 
        ` ● Acudir con blusa o neska reglamentaria limpia y pañuelo al punto de encuentro
          ● El horario de quedada es 15 minutos antes del inicio del evento
          ● Antes del evento se hará un pedido de una blusa reglamentaria de Neska y un banderín como obsequio para la alcaldesa
        `,
        plazasOcupadas: 2,
        plazasMinimas: 2,
        plazasMaximas: 2,
        estado: "CANCELADA",
        responsable: "BST-P-0008",
        antiguedad_min: 5,
        requisito_categoria: "Blusa/Neska",
        plazoInscripcion: new Date(2026, 7, 3, 18, 30),
        plazoDesinscripcion: new Date(2026, 7, 4, 22, 0),
        listaEsperaPosible: true,
        listaEspera: 0
      },

      {
        id: "BST-T-0008",
        nombre: "Turno nocturno en txosna",
        descripcionCorta: "Atención barra de madrugada",
        descripcionLarga: 
        ` ● Apoyo en la txosna de Basatiak durante el turno asignado.
          ● Te encargarás del reparto de bebidas, reposición y mantenimiento básico del orden en la zona de servicio.
          ● En el turno habrá una persona veterana encargada del control del dinero.
        `,
        categoria: "Servicio de bebidas",
        imagen: 6,
        fecha: new Date(2026, 7, 6),
        horaInicio: "23:00",
        horaFin: "03:00",
        ubicacion: "Txosna de Basatiak",
        instrucciones: 
        ` ● Acudir con blusa o neska reglamentaria limpia y pañuelo al punto de encuentro
          ● El horario de quedada es 15 minutos antes del inicio del evento
          ● La persona encargada repartirá el trabajo según asistencia
        `,
        plazasOcupadas: 6,
        plazasMinimas: 2,
        plazasMaximas: 6,
        estado: "ESPERA",
        responsable: "BST-P-0015",
        antiguedad_min: 2,
        requisito_categoria: "Blusa/Neska",
        plazoInscripcion: new Date(2026, 7, 4, 18, 30),
        plazoDesinscripcion: new Date(2026, 7, 5, 22, 0),
        listaEsperaPosible: true,
        listaEspera: 3
      },

      {
        id: "BST-T-0040",
        nombre: "Reparto de bebida en txosna (Fin de fiestas)",
        descripcionCorta: "Servicio de tardeo y reposición",
        descripcionLarga: 
        ` ● Apoyo en la txosna de Basatiak durante el turno asignado.
          ● Te encargarás del reparto de bebidas, reposición y mantenimiento básico del orden en la zona de servicio.
          ● En el turno habrá una persona veterana encargada del control del dinero.
        `,
        categoria: "Servicio de bebidas",
        imagen: 5,
        fecha: new Date(2026, 7, 9),
        horaInicio: "18:00",
        horaFin: "21:30",
        ubicacion: "Txosna de Basatiak",
        instrucciones: 
        ` ● Acudir con blusa o neska reglamentaria limpia y pañuelo al punto de encuentro
          ● El horario de quedada es 15 minutos antes del inicio del evento
          ● La persona encargada repartirá el trabajo según asistencia
      `,
        plazasOcupadas: 2,
        plazasMinimas: 2,
        plazasMaximas: 6,
        estado: "CONFIRMADA",
        responsable: "BST-P-0001",
        antiguedad_min: 2,
        requisito_categoria: "Blusa/Neska",
        plazoInscripcion: new Date(2026, 7, 7, 18, 30),
        plazoDesinscripcion: new Date(2026, 7, 8, 22, 0),
        listaEsperaPosible: true,
        listaEspera: 0
      },

    ];

  /*----------------------------------------------------------------*/  

}
