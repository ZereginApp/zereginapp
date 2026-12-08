import { ComponentFixture, TestBed } from '@angular/core/testing';
import { FormsModule } from '@angular/forms';
import { AsignarPersonaModal } from './asignar-persona-modal.component';
import { CabeceraSeccionComponente } from '../../../../cabecera-seccion-componente/cabecera-seccion-componente.component';
import { TarjetaAsignarTarea } from '../../../../../admin/participantes/modals/asignar-tarea-modal/tarjeta-asignar-tarea/tarjeta-asignar-tarea.component';

describe('AsignarPersonaModal', () => {
  let component: AsignarPersonaModal;
  let fixture: ComponentFixture<AsignarPersonaModal>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [FormsModule], 
      declarations: [
        AsignarPersonaModal,
        CabeceraSeccionComponente,
        TarjetaAsignarTarea
      ]
    })
    .compileComponents();

  fixture = TestBed.createComponent(AsignarPersonaModal);
  component = fixture.componentInstance;

  fixture.componentRef.setInput('tarea', {
    id: 'tarea-1',
    nombre: 'Montaje',
    plazasMaximas: 4,
  });

  fixture.detectChanges();
  await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
