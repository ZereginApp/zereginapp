import { ComponentFixture, TestBed } from '@angular/core/testing';

import { SeccionParticipacion } from './seccion-participacion.component';
import {CabeceraSeccionComponente} from '../../../shared/cabecera-seccion-componente/cabecera-seccion-componente.component';
import { TarjetaGrafico} from '../../../../features/shared/tarjeta-grafico/tarjeta-grafico.component';
import { BarraGrafico } from '../../../../features/shared/tarjeta-grafico/barra-grafico/barra-grafico.component';

describe('SeccionParticipacion', () => {
  let component: SeccionParticipacion;
  let fixture: ComponentFixture<SeccionParticipacion>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [
        SeccionParticipacion,
        CabeceraSeccionComponente,
        TarjetaGrafico,
        BarraGrafico
      ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(SeccionParticipacion);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
