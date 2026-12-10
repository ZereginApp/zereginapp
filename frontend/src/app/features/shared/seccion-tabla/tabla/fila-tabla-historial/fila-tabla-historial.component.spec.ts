import { ComponentFixture, TestBed } from '@angular/core/testing';
import { FilaTablaHistorial } from './fila-tabla-historial.component';
import { AccionHistorial } from '../../../../../models/accion-historial.model';

describe('FilaTablaHistorial', () => {
  let component: FilaTablaHistorial;
  let fixture: ComponentFixture<FilaTablaHistorial>;

  const accionDePrueba: AccionHistorial = {
    id: 'BST-H-0001',
    administradorId: 'BST-P-0006',
    tipoAccion: 'anadir',
    participantesAfectadosIds: ['BST-P-0007'],
    tareaId: 'BST-T-0005',
    tareaDestinoId: null,
    tareasAfectadasIds: [],
    motivo: 'Inscripción realizada por administración para garantizar la cobertura del turno nocturno.',
    fechaHora: new Date(2026, 7, 2, 16, 10)
  };

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [FilaTablaHistorial]
    })
    .compileComponents();

  fixture = TestBed.createComponent(FilaTablaHistorial);
  component = fixture.componentInstance;

  fixture.componentRef.setInput('accion', accionDePrueba);
  await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
