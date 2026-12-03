
import { ComponentFixture, TestBed } from '@angular/core/testing';
import { CommonModule } from '@angular/common';

import { TarjetaAsignarMiembro } from './tarjeta-asignar-miembro.component';
import { CabeceraParticipante } from '../../../../shared/cabecera-participante/cabecera-participante.component';
import { Participante } from '../../../../../models/participante.model';

describe('TarjetaAsignarMiembro', () => {
  let component: TarjetaAsignarMiembro;
  let fixture: ComponentFixture<TarjetaAsignarMiembro>;

  // Participante de prueba para proporcionar los datos que necesita la tarjeta.
  const participantePrueba: Participante = {
    id: 'BST-P-0007',
    nombre: 'Naroa',
    apellidos: 'Etxebarria Agirre',
    categoria: 'Neska',
    email: 'naroa.etxebarria@basatiak.eus',
    telefono: '',
    fechaAlta: new Date(2024, 0, 1),
    avatar: 2,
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
        TarjetaAsignarMiembro,
        CabeceraParticipante
      ],
      imports: [
        CommonModule
      ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(TarjetaAsignarMiembro);
    component = fixture.componentInstance;

    // Proporcionar el participante que normalmente recibiría del componente padre.
    component.participante = participantePrueba;

    // Actualizar la vista después de inicializar el @Input().
    fixture.detectChanges();

    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});