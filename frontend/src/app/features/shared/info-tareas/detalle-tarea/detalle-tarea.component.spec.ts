import { ComponentFixture, TestBed } from '@angular/core/testing';
import { RouterModule } from '@angular/router';
import { registerLocaleData } from '@angular/common';
import localeEs from '@angular/common/locales/es';
import { LOCALE_ID } from '@angular/core';

registerLocaleData(localeEs);

import { DetalleTarea } from './detalle-tarea.component';
import { CabeceraPrincipalComponente } from '../../../../features/shared/cabecera-principal-componente/cabecera-principal-componente.component';
import { CabeceraSeccionComponente } from '../../../../features/shared/cabecera-seccion-componente/cabecera-seccion-componente.component';
import { CabeceraTarea } from '../../../../features/shared/info-tareas/cabecera-tarea/cabecera-tarea.component';
import { TarjetaParticipante } from './tarjeta-participante/tarjeta-participante.component';

import { Tarea } from '../../../../models/tarea.model';

describe('DetalleTarea', () => {
  let component: DetalleTarea;
  let fixture: ComponentFixture<DetalleTarea>;

  // Tarea de prueba para proporcionar los datos que necesita el componente.
  const tareaPrueba: Tarea = {
    id: "BST-T-0004",
    nombre: "Reparto de bebida en txosna",
    descripcionCorta: "Servicio de tardeo y reposición",
    descripcionLarga: 
    ` ● Apoyo en la txosna de Basatiak durante el turno asignado.
      ● Te encargarás del reparto de bebidas, reposición y mantenimiento básico del orden en la zona de servicio.
      ● En el turno habrá una persona veterana encargada del control del dinero.
    `,
    categoria: "Servicio de bebidas",
    imagen: 5,
    fecha: new Date(2026, 7, 5),
    horaInicio: "18:00",
    horaFin: "21:30",
    ubicacion: "Txosna de Basatiak",
    instrucciones: 
    ` ● Acudir con blusa o neska reglamentaria limpia y pañuelo al punto de encuentro
      ● El horario de quedada es 15 minutos antes del inicio del evento
      ● La persona encargada repartirá el trabajo según asistencia
    `,
    plazasOcupadas: 4,
    plazasMinimas: 2,
    plazasMaximas: 6,
    estado: "DISPONIBLE",
    responsable: "BST-P-0004",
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
        DetalleTarea,
        CabeceraPrincipalComponente,
        CabeceraSeccionComponente,
        CabeceraTarea,
        TarjetaParticipante
      ],
      imports: [
        // Permitir que Angular disponga del sistema de rutas.
        RouterModule.forRoot([])
      ],
      providers: [
        // Establecer español como idioma predeterminado del test.
        { provide: LOCALE_ID, useValue: 'es' }
      ]
    })
    .compileComponents();

    // Simular los datos que recibiría el componente al navegar desde otra pantalla.
    window.history.replaceState({
      tarea: tareaPrueba
    }, '');

    fixture = TestBed.createComponent(DetalleTarea);
    component = fixture.componentInstance;

    // Inicializar el componente y recuperar la tarea del estado de navegación.
    fixture.detectChanges();

    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});