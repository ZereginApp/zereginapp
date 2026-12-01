import { ComponentFixture, TestBed } from '@angular/core/testing';
import { registerLocaleData } from '@angular/common';
import localeEs from '@angular/common/locales/es';
import { LOCALE_ID } from '@angular/core';

registerLocaleData(localeEs);

// Componentes compartidos utilizados por Inicio
import { CabeceraPrincipalComponente } from '../../../features/shared/cabecera-principal-componente/cabecera-principal-componente.component';
import { CabeceraSeccionComponente } from '../../../features/shared/cabecera-seccion-componente/cabecera-seccion-componente.component';
import { Calendario } from '../../../features/shared/calendario/calendario.component';

import { ListaTareas } from '../../../features/shared/info-tareas/lista-tareas/lista-tareas.component';
import { TarjetaTarea } from '../../../features/shared/info-tareas/lista-tareas//tarjeta-tarea/tarjeta-tarea.component';
import { CabeceraTarea } from '../../../features/shared/info-tareas/cabecera-tarea/cabecera-tarea.component';

import { Inicio } from './inicio.component';

describe('Inicio', () => {
  let component: Inicio;
  let fixture: ComponentFixture<Inicio>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [
        Inicio,
        CabeceraPrincipalComponente,
        CabeceraSeccionComponente,
        Calendario,
        ListaTareas,
        TarjetaTarea,
        CabeceraTarea
      ],
      providers: [
        // Establecer español como idioma predeterminado del test
        { provide: LOCALE_ID, useValue: 'es' }
      ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(Inicio);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
