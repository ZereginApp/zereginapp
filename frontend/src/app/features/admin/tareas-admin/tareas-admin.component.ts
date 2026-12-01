import { Component } from '@angular/core';
import { CalendarioService } from '../../../services/calendario/calendario.service';
import { Tarea } from '../../../models/tarea.model';

@Component({
  selector: 'app-tareas-admin',
  standalone: false,
  templateUrl: './tareas-admin.component.html',
  styleUrl: './tareas-admin.component.css',
})
export class TareasAdmin {

  /*-------------- LÓGICA DEL CALENDARIO --------------- */

  // Fecha seleccionada en el calendario
  fechaSeleccionada!: Date;

  constructor(public calendario: CalendarioService) {}

  /*---------------------------------------------------- */


  /*------------ LÓGICA PARA EXPORTAR LA TABLA A UN PDF ----------- */
    exportarPDF(): void {

        // LÓGICA ANGULAR:
        // - Obtener los participantes que se desean exportar.
        // - Generar el documento PDF.
        // - Descargar el archivo en el dispositivo.

    }
  /*--------------------------------------------------------------- */

  /*---------------------- LÓGICA DE TAREAS ---------------------- */

  // Lista de tareas programadas para el día 5 de agosto de 2026.
  tareas: Tarea[] = [

      {
          id: "BST-T-0001",
          nombre: "Montaje de escenario",
          descripcionCorta: "Montaje de la estructura central y equipos de sonido",
          categoria: "Infraestructuras y sonido",
          imagen: 1,
          fecha: new Date(2026, 7, 5),
          horaInicio: "10:00",
          horaFin: "12:30",
          ubicacion: "Carpa de Basatiak - Plaza del Machete",
          plazasOcupadas: 2,
          plazasMaximas: 4,
          estado: "DISPONIBLE",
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
          categoria: "Seguridad",
          imagen: 2,
          fecha: new Date(2026, 7, 5),
          horaInicio: "13:00",
          horaFin: "15:00",
          ubicacion: "Carpa de Basatiak - Plaza del Machete",
          plazasOcupadas: 4,
          plazasMaximas: 5,
          estado: "DISPONIBLE",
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
          categoria: "Música y espectáculos",
          imagen: 3,
          fecha: new Date(2026, 7, 5),
          horaInicio: "12:00",
          horaFin: "14:00",
          ubicacion: "Carpa de Basatiak - Plaza del Machete",
          plazasOcupadas: 3,
          plazasMaximas: 5,
          estado: "DISPONIBLE",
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
          categoria: "Servicio de bebidas",
          imagen: 5,
          fecha: new Date(2026, 7, 5),
          horaInicio: "18:00",
          horaFin: "21:30",
          ubicacion: "Txosna de Basatiak",
          plazasOcupadas: 4,
          plazasMaximas: 6,
          estado: "DISPONIBLE",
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
          categoria: "Servicio de bebidas",
          imagen: 6,
          fecha: new Date(2026, 7, 5),
          horaInicio: "23:00",
          horaFin: "03:00",
          ubicacion: "Txosna de Basatiak",
          plazasOcupadas: 6,
          plazasMaximas: 6,
          estado: "COMPLETA",
          antiguedad_min: 2,
          requisito_categoria: "Blusa/Neska",
          plazoInscripcion: new Date(2026, 7, 3, 18, 30),
          plazoDesinscripcion: new Date(2026, 7, 4, 22, 0),
          listaEsperaPosible: true,
          listaEspera: 0
      },

      {
          id: "BST-T-0006",
          nombre: "Visita institucional en el ayuntamiento",
          descripcionCorta: "Recepción de la alcaldesa y lunch",
          categoria: "Visitas institucionales",
          imagen: 7,
          fecha: new Date(2026, 7, 5),
          horaInicio: "11:00",
          horaFin: "14:00",
          ubicacion: "Ayuntamiento",
          plazasOcupadas: 2,
          plazasMaximas: 2,
          estado: "CANCELADA",
          antiguedad_min: 5,
          requisito_categoria: "Blusa/Neska",
          plazoInscripcion: new Date(2026, 7, 3, 18, 30),
          plazoDesinscripcion: new Date(2026, 7, 4, 22, 0),
          listaEsperaPosible: false,
          listaEspera: 0
      }

  ];

  /*------------------------------------------------------------- */

}
