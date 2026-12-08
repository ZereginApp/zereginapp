import { ComponentFixture, TestBed } from '@angular/core/testing';

import { TarjetaAsignarTarea } from './tarjeta-asignar-tarea.component';
import { Tarea } from '../../../../../../models/tarea.model';

describe('TarjetaAsignarTarea', () => {
  let component: TarjetaAsignarTarea;
  let fixture: ComponentFixture<TarjetaAsignarTarea>;

  const tareaDePrueba: Tarea = {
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
  }

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [TarjetaAsignarTarea]
    })
    .compileComponents();

    fixture = TestBed.createComponent(TarjetaAsignarTarea);
    component = fixture.componentInstance;

    fixture.componentRef.setInput('tarea', tareaDePrueba);
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
