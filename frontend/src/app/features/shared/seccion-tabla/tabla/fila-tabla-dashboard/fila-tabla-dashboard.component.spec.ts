import { ComponentFixture, TestBed } from '@angular/core/testing';
import { CommonModule } from '@angular/common';
import { RouterModule } from '@angular/router';

import { FilaTablaDashboard } from './fila-tabla-dashboard.component';
import { CabeceraTarea } from '../../../info-tareas/cabecera-tarea/cabecera-tarea.component';
import { Tarea } from '../../../../../models/tarea.model';

describe('FilaTablaDashboard', () => {
  let component: FilaTablaDashboard;
  let fixture: ComponentFixture<FilaTablaDashboard>;

  // Tarea de prueba para proporcionar los datos que necesita la fila.
  const tareaPrueba: Tarea = {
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
  };

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [
        FilaTablaDashboard,
        CabeceraTarea
      ],
      imports: [
        CommonModule,
        RouterModule.forRoot([])
      ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(FilaTablaDashboard);
    component = fixture.componentInstance;

    // Proporcionar la tarea que normalmente recibiría del componente padre.
    component.tarea = tareaPrueba;

    // Actualizar la vista después de inicializar el @Input().
    fixture.detectChanges();

    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});