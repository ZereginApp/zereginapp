import { ComponentFixture, TestBed } from '@angular/core/testing';
import { registerLocaleData } from '@angular/common';
import localeEs from '@angular/common/locales/es';
import { LOCALE_ID } from '@angular/core';

registerLocaleData(localeEs);

import { FichaParticipante } from './ficha-participante.component';
import { CabeceraPrincipalComponente } from '../../../../features/shared/cabecera-principal-componente/cabecera-principal-componente.component';
import { CabeceraSeccionComponente } from '../../../../features/shared/cabecera-seccion-componente/cabecera-seccion-componente.component';
import { CabeceraParticipante } from '../../../../features/shared/cabecera-participante/cabecera-participante.component';
import { SeccionResumen } from '../../../../features/shared/seccion-resumen/seccion-resumen.component';
import { TarjetaResumen } from '../../../../features/shared/seccion-resumen/tarjeta-resumen/tarjeta-resumen.component';

import { ListaTareas } from '../../../../features/shared/info-tareas/lista-tareas/lista-tareas.component';
import { TarjetaTarea } from '../../../../features/shared/info-tareas/lista-tareas//tarjeta-tarea/tarjeta-tarea.component';
import { CabeceraTarea } from '../../../../features/shared/info-tareas/cabecera-tarea/cabecera-tarea.component';

import { Participante } from '../../../../models/participante.model';

describe('FichaParticipante', () => {
  let component: FichaParticipante;
  let fixture: ComponentFixture<FichaParticipante>;

  // Participante de prueba para proporcionar los datos que necesita el componente.
  const participantePrueba: Participante = {
    id: 'BST-P-0007',
    nombre: 'Naroa',
    apellidos: 'Etxebarria Agirre',
    categoria: 'Neska',
    email: 'naroa.etxebarria@basatiak.eus',
    telefono: '',
    fechaAlta: new Date(2024, 0, 1),

    // No incluimos avatar para comprobar que es realmente opcional.

    cuadrilla: 'Basatiak',
    rolInterno: 'Usuario/a',
    estadoCuenta: 'Invitación pendiente',
    cuota: 'Al corriente',
    tareas: 1,
    numHorasCompromiso: 2
  };

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [
        FichaParticipante,
        CabeceraPrincipalComponente,
        CabeceraSeccionComponente,
        CabeceraParticipante,
        SeccionResumen,
        TarjetaResumen,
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

    // Simular los datos que recibiría el componente al navegar desde otra pantalla.
    window.history.replaceState({
      participante: participantePrueba
    }, '');

    fixture = TestBed.createComponent(FichaParticipante);
    component = fixture.componentInstance;

    // Inicializar el componente y recuperar el participante del estado de navegación.
    fixture.detectChanges();

    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
