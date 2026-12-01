
import { ComponentFixture, TestBed } from '@angular/core/testing';

import { CabeceraParticipante } from './cabecera-participante.component';
import { Participante } from '../../../models/participante.model';

describe('CabeceraParticipante', () => {
  let component: CabeceraParticipante;
  let fixture: ComponentFixture<CabeceraParticipante>;

  // Participante de prueba para proporcionar los datos que necesita el componente.
  const participantePrueba: Participante = {
    id: 'BST-P-0001',
    nombre: 'Ane',
    apellidos: 'García López',
    categoria: 'Blusa',
    email: 'ane@example.com',
    fechaAlta: new Date(2020, 0, 15),

    // No incluimos avatar para comprobar que es realmente opcional.

    cuadrilla: 'Basatiak',
    rolInterno: 'Usuario/a',
    estadoCuenta: 'Cuenta activa',
    cuota: 'Al corriente'
  };

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [CabeceraParticipante]
    })
    .compileComponents();

    fixture = TestBed.createComponent(CabeceraParticipante);
    component = fixture.componentInstance;

    // Proporcionar los datos que normalmente recibiría del componente padre.
    component.participante = participantePrueba;
    component.destino = 'Ficha';

    // Actualizar la vista después de inicializar los @Input().
    fixture.detectChanges();

    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
