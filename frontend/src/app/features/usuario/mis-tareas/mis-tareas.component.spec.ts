import { ComponentFixture, TestBed } from '@angular/core/testing';
import { registerLocaleData } from '@angular/common';
import localeEs from '@angular/common/locales/es';
import { LOCALE_ID } from '@angular/core';

registerLocaleData(localeEs);

import { MisTareas } from './mis-tareas.component';

// Componentes compartidos utilizados por MisTareas
import { CabeceraPrincipalComponente } from '../../../features/shared/cabecera-principal-componente/cabecera-principal-componente.component';
import { CabeceraSeccionComponente } from '../../../features/shared/cabecera-seccion-componente/cabecera-seccion-componente.component';
import { Filtros } from '../../../features/shared/filtros/filtros.component';
import { FiltroTexto } from '../../../features/shared/filtros/filtro-texto/filtro-texto.component';
import { FiltrosBoton } from '../../../features/shared/filtros/filtros-boton/filtros-boton.component';

import { ListaTareas } from '../../../features/shared/info-tareas/lista-tareas/lista-tareas.component';
import { TarjetaTarea } from '../../../features/shared/info-tareas/lista-tareas//tarjeta-tarea/tarjeta-tarea.component';
import { CabeceraTarea } from '../../../features/shared/info-tareas/cabecera-tarea/cabecera-tarea.component';

import { SeccionResumen } from '../../../features/shared/seccion-resumen/seccion-resumen.component';
import { TarjetaResumen } from '../../../features/shared/seccion-resumen/tarjeta-resumen/tarjeta-resumen.component';

describe('MisTareas', () => {
  let component: MisTareas;
  let fixture: ComponentFixture<MisTareas>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [
        MisTareas,
        CabeceraPrincipalComponente,
        CabeceraSeccionComponente, 
        ListaTareas,
        TarjetaTarea,
        CabeceraTarea,
        Filtros,
        FiltroTexto,
        FiltrosBoton,
        SeccionResumen,
        TarjetaResumen
      ],
      providers: [
        // Establecer español como idioma predeterminado del test
        { provide: LOCALE_ID, useValue: 'es' }
      ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(MisTareas);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
