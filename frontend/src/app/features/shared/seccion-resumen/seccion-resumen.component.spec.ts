import { ComponentFixture, TestBed } from '@angular/core/testing';

import { SeccionResumen } from './seccion-resumen.component';
import { CabeceraSeccionComponente } from '../../../features/shared/cabecera-seccion-componente/cabecera-seccion-componente.component';

describe('SeccionResumen', () => {
  let component: SeccionResumen;
  let fixture: ComponentFixture<SeccionResumen>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [
        SeccionResumen, 
        CabeceraSeccionComponente
      ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(SeccionResumen);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
