import { Component } from '@angular/core';
import { CalendarioService } from '../../../services/calendario/calendario.service';
import { Participante } from '../../../models/participante.model';
import { Tarea } from '../../../models/tarea.model';

@Component({
  selector: 'app-dashboard',
  standalone: false,
  templateUrl: './dashboard.component.html',
  styleUrl: './dashboard.component.css',
})
export class Dashboard {

  /*-------------------- LÓGICA DEL CALENDARIO -------------------- */

  constructor(public calendario: CalendarioService) {}

  /*--------------------------------------------------------------- */


  /*------------ LÓGICA PARA EXPORTAR LA TABLA A UN PDF ----------- */

    exportarPDF(): void {

        // LÓGICA ANGULAR:
        // - Obtener los participantes que se desean exportar.
        // - Generar el documento PDF.
        // - Descargar el archivo en el dispositivo.

    }

  /*--------------------------------------------------------------- */


  /*------------- LISTA DE TAREAS PARA COMPROBACIONES ------------- */

  // Lista de tareas programadas para el día 5 de agosto de 2026.
  tareas: Tarea[] = [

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
          estado: "DISPONIBLE",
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
      }

  ];

  /*------------------------------------------------------------- */


  /*---------- LISTA DE PARTICIPANTES PARA COMPROBACIONES --------- */

    // Número total de participantes que no tienen ninguna tarea asignada.
    personasSinTarea: number = 7;

    // Lista de participantes sin tareas asignadas.
    miembrosSinTarea: Participante[] = [

        {
            id: 'BST-P-0056',
            nombre: 'Aitor',
            apellidos: 'Goikoetxea',
            categoria: 'Blusa',
            email: 'aitor.goikoetxea@basatiak.eus',
            telefono: '657544330',
            fechaAlta: new Date(2022, 0, 1),
            avatar: 5,
            cuadrilla: 'Basatiak',
            rolInterno: 'Usuario/a',
            estadoCuenta: 'Cuenta activa',
            cuota: 'Al corriente',
            tareas: 0,
            numHorasCompromiso: 0
        },

        {
            id: 'BST-P-0033',
            nombre: 'Leire',
            apellidos: 'Uriarte',
            categoria: 'Neska',
            email: 'leire.uriarte@basatiak.eus',
            telefono: '698523568',
            fechaAlta: new Date(2024, 0, 1),
            avatar: 2,
            cuadrilla: 'Basatiak',
            rolInterno: 'Usuario/a',
            estadoCuenta: 'Cuenta activa',
            cuota: 'Al corriente',
            tareas: 0,
            numHorasCompromiso: 0
        },

        {
            id: 'BST-P-0045',
            nombre: 'Mikel',
            apellidos: 'Barandiaran',
            categoria: 'Blusa',
            email: 'mikel.barandiaran@basatiak.eus',
            telefono: '678901234',
            fechaAlta: new Date(2019, 0, 1),
            avatar: 3,
            cuadrilla: 'Basatiak',
            rolInterno: 'Usuario/a',
            estadoCuenta: 'Cuenta activa',
            cuota: 'Al corriente',
            tareas: 0,
            numHorasCompromiso: 0
        },

        {
            id: 'BST-P-0069',
            nombre: 'Iker',
            apellidos: 'Ereño',
            categoria: 'Blusa',
            email: 'iker.ereno@basatiak.eus',
            telefono: '685563324',
            fechaAlta: new Date(2025, 0, 1),
            avatar: 4,
            cuadrilla: 'Basatiak',
            rolInterno: 'Usuario/a',
            estadoCuenta: 'Cuenta activa',
            cuota: 'Al corriente',
            tareas: 0,
            numHorasCompromiso: 0
        }

    ];

  /*--------------------------------------------------------------- */

}