import { ComponentFixture, TestBed } from '@angular/core/testing';

import { SeccionTabla } from './seccion-tabla.component';
import { CabeceraSeccionComponente } from '../../../features/shared/cabecera-seccion-componente/cabecera-seccion-componente.component';

describe('SeccionTabla', () => {
  let component: SeccionTabla;
  let fixture: ComponentFixture<SeccionTabla>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [
        SeccionTabla, 
        CabeceraSeccionComponente
      ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(SeccionTabla);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
