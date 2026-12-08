import { ComponentFixture, TestBed } from '@angular/core/testing';

import { EditarPerfilModal } from './editar-perfil-modal.component';
import { CabeceraSeccionComponente } from '../../../../shared/cabecera-seccion-componente/cabecera-seccion-componente.component';
import { Participante } from '../../../../../models/participante.model';

describe('EditarPerfilModal', () => {
  let component: EditarPerfilModal;
  let fixture: ComponentFixture<EditarPerfilModal>;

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
      declarations: [
        EditarPerfilModal,
        CabeceraSeccionComponente
      ]
    }).compileComponents();

    fixture = TestBed.createComponent(EditarPerfilModal);
    component = fixture.componentInstance;

    fixture.componentRef.setInput('participante', participanteDePrueba);
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});