import { ComponentFixture, TestBed } from '@angular/core/testing';

import { CompromisoMinimo } from './compromiso-minimo.component';

import { CabeceraSeccionComponente } from '../../../../features/shared/cabecera-seccion-componente/cabecera-seccion-componente.component';

describe('CompromisoMinimo', () => {
  let component: CompromisoMinimo;
  let fixture: ComponentFixture<CompromisoMinimo>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [
        CompromisoMinimo,
        CabeceraSeccionComponente
      ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(CompromisoMinimo);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
