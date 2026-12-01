import { ComponentFixture, TestBed } from '@angular/core/testing';
import { RouterModule } from '@angular/router';
import { registerLocaleData } from '@angular/common';
import localeEs from '@angular/common/locales/es';
import { LOCALE_ID } from '@angular/core';

registerLocaleData(localeEs);


import { TareasAdmin } from './tareas-admin.component';

// Componentes compartidos utilizados por Dashboard
import { CabeceraPrincipalComponente } from '../../../features/shared/cabecera-principal-componente/cabecera-principal-componente.component';
import { CabeceraSeccionComponente } from '../../../features/shared/cabecera-seccion-componente/cabecera-seccion-componente.component';
import { Calendario } from '../../../features/shared/calendario/calendario.component';
import { SeccionResumen } from '../../../features/shared/seccion-resumen/seccion-resumen.component';
import { TarjetaResumen } from '../../../features/shared/seccion-resumen/tarjeta-resumen/tarjeta-resumen.component';
import { SeccionTabla } from '../../../features/shared/seccion-tabla/seccion-tabla.component';
import { Tabla } from '../../../features/shared/seccion-tabla/tabla/tabla.component';
import { Filtros } from '../../../features/shared/filtros/filtros.component';
import { FiltroTexto } from '../../../features/shared/filtros/filtro-texto/filtro-texto.component';
import { FiltrosBoton } from '../../../features/shared/filtros/filtros-boton/filtros-boton.component';
import { CabeceraParticipante } from '../../../features/shared/cabecera-participante/cabecera-participante.component';
import { CanalAvisos} from './canal-avisos/canal-avisos.component';

// Directivas y componentes de la tabla
import { CabeceraTabla } from '../../../features/shared/seccion-tabla/tabla/cabecera-tabla/cabecera-tabla.component';
import { CabeceraTarea } from '../../../features/shared/info-tareas/cabecera-tarea/cabecera-tarea.component';
import { FilaTablaTareas } from '../../../features/shared/seccion-tabla/tabla/fila-tabla-tareas/fila-tabla-tareas.component';
import { PieTabla } from '../../../features/shared/seccion-tabla/tabla/pie-tabla/pie-tabla.component';

import { TarjetaGrafico} from '../../../features/shared/tarjeta-grafico/tarjeta-grafico.component';
import { BarraGrafico } from '../../../features/shared/tarjeta-grafico/barra-grafico/barra-grafico.component';

describe('TareasAdmin', () => {
  let component: TareasAdmin;
  let fixture: ComponentFixture<TareasAdmin>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [
        RouterModule.forRoot([]) // Importa RouterModule con rutas vacías para pruebas
      ],
      declarations: [
        TareasAdmin,

        // Componentes compartidos
        CabeceraPrincipalComponente,
        CabeceraSeccionComponente,
        Calendario,
        SeccionResumen,
        TarjetaResumen,
        SeccionTabla,
        Tabla,
        Filtros,
        FiltroTexto,
        FiltrosBoton,
        CabeceraParticipante,
        CabeceraTabla,
        CabeceraTarea,
        FilaTablaTareas,
        PieTabla,
        TarjetaGrafico,
        BarraGrafico,
        CanalAvisos
      ],
      providers: [
        { provide: LOCALE_ID, useValue: 'es' } // Configura el locale a español
      ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(TareasAdmin);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
