import { ComponentFixture, TestBed } from '@angular/core/testing';
import { FormsModule } from '@angular/forms';

import { BajaParticipanteModal } from './baja-participante-modal.component';
import { CabeceraSeccionComponente } from '../../../../shared/cabecera-seccion-componente/cabecera-seccion-componente.component';
import { CabeceraParticipante } from '../../../../shared/cabecera-participante/cabecera-participante.component';

import { Participante } from '../../../../../models/participante.model';

describe('BajaParticipanteModal', () => {
  let component: BajaParticipanteModal;
  let fixture: ComponentFixture<BajaParticipanteModal>;

  // Participante de prueba para proporcionar los datos que necesita el componente.
  const participantePrueba: Participante = {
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

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [FormsModule],      
      declarations: [
        BajaParticipanteModal,
        CabeceraSeccionComponente,
        CabeceraParticipante
      ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(BajaParticipanteModal);
    component = fixture.componentInstance;

    fixture.componentRef.setInput('participante', participantePrueba);
    fixture.detectChanges();
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
