import { ComponentFixture, TestBed } from '@angular/core/testing';
import { registerLocaleData } from '@angular/common';
import localeEs from '@angular/common/locales/es';
import { LOCALE_ID } from '@angular/core';

registerLocaleData(localeEs);

import { MoverTareaModal } from './mover-tarea-modal.component';
import { CabeceraSeccionComponente } from '../../../../shared/cabecera-seccion-componente/cabecera-seccion-componente.component';
import { CabeceraParticipante } from '../../../../shared/cabecera-participante/cabecera-participante.component';
import { Calendario } from '../../../../shared/calendario/calendario.component';

import { Participante } from '../../../../../models/participante.model';
import { Tarea } from '../../../../../models/tarea.model';

describe('MoverTareaModal', () => {
  let component: MoverTareaModal;
  let fixture: ComponentFixture<MoverTareaModal>;

  // Participante de prueba para proporcionar los datos que necesita el componente.
  const participanteDePrueba: Participante = {
    id: 'BST-P-0007',
    nombre: 'Naroa',
    apellidos: 'Etxebarria Agirre',
    categoria: 'Neska',
    email: 'naroa.etxebarria@basatiak.eus',
    telefono: '',
    fechaAlta: new Date(2024, 0, 1),
    avatar:2,
    cuadrilla: 'Basatiak',
    rolInterno: 'Usuario/a',
    estadoCuenta: 'Invitación pendiente',
    cuota: 'Al corriente',
    tareas: 1,
    numHorasCompromiso: 2
  };

  // Tarea de prueba para proporcionar los datos que necesita la tarjeta.
  const tareaDePrueba: Tarea = {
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
        MoverTareaModal,
        CabeceraSeccionComponente,
        CabeceraParticipante,
        Calendario
      ],
      providers: [
        // Establecer español como idioma predeterminado del test
        { provide: LOCALE_ID, useValue: 'es' }
      ]
    })
    .compileComponents();

  fixture = TestBed.createComponent(MoverTareaModal);
  component = fixture.componentInstance;

  fixture.componentRef.setInput('participante', participanteDePrueba);
  fixture.componentRef.setInput('tareaOrigen', tareaDePrueba);

  await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});