import { ComponentFixture, TestBed } from '@angular/core/testing';
import { registerLocaleData } from '@angular/common';
import localeEs from '@angular/common/locales/es';
import { LOCALE_ID } from '@angular/core';

registerLocaleData(localeEs);

// Componentes compartidos utilizados por Inicio
import { CabeceraPrincipalComponente } from '../../../features/shared/cabecera-principal-componente/cabecera-principal-componente.component';
import { CabeceraSeccionComponente } from '../../../features/shared/cabecera-seccion-componente/cabecera-seccion-componente.component';
import { Calendario } from '../../../features/shared/calendario/calendario.component';

import { Filtros } from '../../../features/shared/filtros/filtros.component';
import { FiltroTexto } from '../../../features/shared/filtros/filtro-texto/filtro-texto.component';
import { FiltrosBoton } from '../../../features/shared/filtros/filtros-boton/filtros-boton.component';

import { ListaTareas } from '../../../features/shared/info-tareas/lista-tareas/lista-tareas.component';
import { TarjetaTarea } from '../../../features/shared/info-tareas/lista-tareas//tarjeta-tarea/tarjeta-tarea.component';
import { CabeceraTarea } from '../../../features/shared/info-tareas/cabecera-tarea/cabecera-tarea.component';

import { Tareas } from './tareas.component';

describe('Tareas', () => {
  let component: Tareas;
  let fixture: ComponentFixture<Tareas>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [
        Tareas,
        CabeceraPrincipalComponente,
        CabeceraSeccionComponente,
        Calendario,
        ListaTareas,
        TarjetaTarea,
        CabeceraTarea,
        Filtros,
        FiltroTexto,
        FiltrosBoton
      ],
      providers: [
        // Establecer español como idioma predeterminado del test
        { provide: LOCALE_ID, useValue: 'es' }
      ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(Tareas);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
