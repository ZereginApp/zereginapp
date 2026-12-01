
import { ComponentFixture, TestBed } from '@angular/core/testing';
import { RouterModule } from '@angular/router';
import { registerLocaleData } from '@angular/common';
import localeEs from '@angular/common/locales/es';
import { LOCALE_ID } from '@angular/core';

registerLocaleData(localeEs);

import { CabeceraTarea } from '../../../info-tareas/cabecera-tarea/cabecera-tarea.component';

import { TarjetaTarea } from './tarjeta-tarea.component';
import { Tarea } from '../../../../../models/tarea.model';

describe('TarjetaTarea', () => {
  let component: TarjetaTarea;
  let fixture: ComponentFixture<TarjetaTarea>;

  // Tarea de prueba para proporcionar los datos que necesita la tarjeta.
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
        TarjetaTarea,
        CabeceraTarea
      ],
      imports: [
        // Permitir que Angular disponga del sistema de rutas.
        RouterModule.forRoot([])
      ],
      providers: [
        // Establecer español como idioma predeterminado del test
        { provide: LOCALE_ID, useValue: 'es' }
      ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(TarjetaTarea);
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
