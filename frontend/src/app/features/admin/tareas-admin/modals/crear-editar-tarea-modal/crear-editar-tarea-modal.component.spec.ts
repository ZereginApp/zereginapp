import { ComponentFixture, TestBed } from '@angular/core/testing';
import { FormsModule } from '@angular/forms';

import { CrearEditarTareaModal } from './crear-editar-tarea-modal.component';

import { CabeceraSeccionComponente } from '../../../../shared/cabecera-seccion-componente/cabecera-seccion-componente.component';

describe('CrearEditarTareaModal', () => {
  let component: CrearEditarTareaModal;
  let fixture: ComponentFixture<CrearEditarTareaModal>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [FormsModule],
      declarations: [
        CrearEditarTareaModal,
        CabeceraSeccionComponente
      ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(CrearEditarTareaModal);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
