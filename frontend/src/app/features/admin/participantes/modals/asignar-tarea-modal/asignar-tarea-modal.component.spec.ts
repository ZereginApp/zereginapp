import { ComponentFixture, TestBed } from '@angular/core/testing';
import { FormsModule } from '@angular/forms';
import { registerLocaleData } from '@angular/common';
import localeEs from '@angular/common/locales/es';
import { LOCALE_ID } from '@angular/core';

registerLocaleData(localeEs);

import { AsignarTareaModal } from './asignar-tarea-modal.component';
import { CabeceraSeccionComponente } from '../../../../shared/cabecera-seccion-componente/cabecera-seccion-componente.component';
import { CabeceraParticipante } from '../../../../shared/cabecera-participante/cabecera-participante.component';
import { Calendario } from '../../../../shared/calendario/calendario.component';
import { Participante } from '../../../../../models/participante.model';

describe('AsignarTareaModal', () => {
  let component: AsignarTareaModal;
  let fixture: ComponentFixture<AsignarTareaModal>;

  const participanteDePrueba: Participante = {
    id: 'BST-P-0001',
    nombre: 'Ane',
    apellidos: 'García Mendizabal',
    categoria: 'Neska',
    email: 'ane@example.com',
    telefono: '600000000',
    fechaAlta: new Date(2022, 4, 14),
    avatar: 1,
    cuadrilla: 'Basatiak',
    rolInterno: 'Usuario/a',
    estadoCuenta: 'Cuenta activa',
    cuota: 'Al corriente',
    tareas: 2,
    numHorasCompromiso: 6
  };

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [FormsModule],      
      declarations: [
        AsignarTareaModal,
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

    fixture = TestBed.createComponent(AsignarTareaModal);
    component = fixture.componentInstance;
    fixture.componentRef.setInput('participante', participanteDePrueba);
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
