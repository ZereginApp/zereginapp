
import { ComponentFixture, TestBed } from '@angular/core/testing';
import { CommonModule } from '@angular/common';
import { RouterModule } from '@angular/router';

import { FilaTablaParticipantes } from './fila-tabla-participantes.component';
import { CabeceraParticipante } from '../../../cabecera-participante/cabecera-participante.component';
import { Participante } from '../../../../../models/participante.model';

describe('FilaTablaParticipantes', () => {
  let component: FilaTablaParticipantes;
  let fixture: ComponentFixture<FilaTablaParticipantes>;

  // Participante de prueba para proporcionar los datos que necesita la fila.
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
        FilaTablaParticipantes,
        CabeceraParticipante
      ],
      imports: [
        CommonModule,
        RouterModule.forRoot([])
      ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(FilaTablaParticipantes);
    component = fixture.componentInstance;

    // Proporcionar los datos que normalmente recibiría del componente padre.
    component.participante = participantePrueba;
    component.destino = 'Tabla';

    // Actualizar la vista después de inicializar los @Input().
    fixture.detectChanges();

    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
