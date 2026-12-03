
import { ComponentFixture, TestBed } from '@angular/core/testing';
import { CommonModule } from '@angular/common';

import { FichaCuadrilla } from './ficha-cuadrilla.component';
import { CabeceraSeccionComponente } from '../../../shared/cabecera-seccion-componente/cabecera-seccion-componente.component';
import { Participante } from '../../../../models/participante.model';

describe('FichaCuadrilla', () => {
  let component: FichaCuadrilla;
  let fixture: ComponentFixture<FichaCuadrilla>;

  // Participante de prueba para proporcionar los datos necesarios.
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
        FichaCuadrilla,
        CabeceraSeccionComponente
      ],
      imports: [
        CommonModule
      ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(FichaCuadrilla);
    component = fixture.componentInstance;

    // Proporcionar el participante antes de actualizar la vista.
    component.participante = participantePrueba;

    fixture.detectChanges();

    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
