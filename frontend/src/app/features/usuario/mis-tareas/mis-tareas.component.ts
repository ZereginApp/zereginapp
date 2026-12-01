import { Component } from '@angular/core';
import { Tarea } from '../../../models/tarea.model';

@Component({
  selector: 'app-mis-tareas',
  standalone: false,
  templateUrl: './mis-tareas.component.html',
  styleUrl: './mis-tareas.component.css',
})
export class MisTareas {

  // Lista de tareas programadas para el día 5 de agosto de 2026.
  misTareas: Tarea[] = [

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
          estado: "CONFIRMADA",
          antiguedad_min: 2,
          requisito_categoria: "Blusa/Neska",
          plazoInscripcion: new Date(2026, 7, 3, 18, 30),
          plazoDesinscripcion: new Date(2026, 7, 4, 22, 0),
          listaEsperaPosible: true,
          listaEspera: 0
      },

      {
          id: "BST-T-0004",
          nombre: "Reparto de bebida en txosna (Fin de fiestas)",
          descripcionCorta: "Servicio de tardeo y reposición",
          categoria: "Servicio de bebidas",
          imagen: 5,
          fecha: new Date(2026, 7, 9),
          horaInicio: "18:00",
          horaFin: "21:30",
          ubicacion: "Txosna de Basatiak",
          plazasOcupadas: 2,
          plazasMaximas: 6,
          estado: "CONFIRMADA",
          antiguedad_min: 2,
          requisito_categoria: "Blusa/Neska",
          plazoInscripcion: new Date(2026, 7, 7, 18, 30),
          plazoDesinscripcion: new Date(2026, 7, 8, 22, 0),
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
          estado: "ESPERA",
          antiguedad_min: 2,
          requisito_categoria: "Blusa/Neska",
          plazoInscripcion: new Date(2026, 7, 3, 18, 30),
          plazoDesinscripcion: new Date(2026, 7, 4, 22, 0),
          listaEsperaPosible: true,
          listaEspera: 0
      },

      {
          id: "BST-T-0000",
          nombre: "Asamblea informativa e instrucciones",
          descripcionCorta: "Instrucciones y normas de seguridad para voluntarios",
          categoria: "Asamblea",
          imagen: 0,
          fecha: new Date(2026, 7, 4),
          horaInicio: "11:00",
          horaFin: "12:00",
          ubicacion: "Local de Basatiak",
          plazasOcupadas: 0,
          plazasMaximas: 28,
          estado: "FINALIZADA",
          antiguedad_min: 0,
          requisito_categoria: "Blusa/Neska",
          plazoInscripcion: new Date(2026, 7, 2, 18, 30),
          plazoDesinscripcion: new Date(2026, 7, 3, 12, 0),
          listaEsperaPosible: false,
          listaEspera: 0
      }

  ];


}
