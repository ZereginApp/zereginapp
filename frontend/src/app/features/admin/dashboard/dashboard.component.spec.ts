
import { ComponentFixture, TestBed } from '@angular/core/testing';
import { RouterModule } from '@angular/router';
import { registerLocaleData } from '@angular/common';
import localeEs from '@angular/common/locales/es';
import { LOCALE_ID } from '@angular/core';

registerLocaleData(localeEs);

// Componente principal
import { Dashboard } from './dashboard.component';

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


// Directivas y componentes de la tabla
import { CabeceraTabla } from '../../../features/shared/seccion-tabla/tabla/cabecera-tabla/cabecera-tabla.component';
import { CabeceraTarea } from '../../../features/shared/info-tareas/cabecera-tarea/cabecera-tarea.component';
import { FilaTablaDashboard } from '../../../features/shared/seccion-tabla/tabla/fila-tabla-dashboard/fila-tabla-dashboard.component';
import { PieTabla } from '../../../features/shared/seccion-tabla/tabla/pie-tabla/pie-tabla.component';

// Componentes propios del Dashboard
import { MiembrosSinTarea } from './miembros-sin-tarea/miembros-sin-tarea.component';
import { TarjetaAsignarMiembro } from './miembros-sin-tarea/tarjeta-asignar-miembro/tarjeta-asignar-miembro.component';
import { NotificacionPush } from './notificacion-push/notificacion-push.component';

describe('Dashboard', () => {
  let component: Dashboard;
  let fixture: ComponentFixture<Dashboard>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [
        RouterModule.forRoot([])
      ],
      declarations: [
        Dashboard,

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
        TarjetaAsignarMiembro,
        CabeceraParticipante,
        // Tabla
        CabeceraTabla,
        CabeceraTarea,
        FilaTablaDashboard,
        PieTabla,

        // Componentes del Dashboard
        MiembrosSinTarea,
        NotificacionPush
      ],
      providers: [
        // Establecer español como idioma predeterminado del test
        { provide: LOCALE_ID, useValue: 'es' }
      ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(Dashboard);
    component = fixture.componentInstance;

    // Ejecutamos la detección de cambios para renderizar la plantilla
    fixture.detectChanges();

    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
