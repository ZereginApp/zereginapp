import { ComponentFixture, TestBed } from '@angular/core/testing';

import { Estadisticas } from './estadisticas.component';
import { CabeceraPrincipalComponente } from '../../../features/shared/cabecera-principal-componente/cabecera-principal-componente.component';
import { CabeceraSeccionComponente } from '../../../features/shared/cabecera-seccion-componente/cabecera-seccion-componente.component';

import { SeccionResumen } from '../../../features/shared/seccion-resumen/seccion-resumen.component';
import { TarjetaResumen } from '../../../features/shared/seccion-resumen/tarjeta-resumen/tarjeta-resumen.component';

import { SeccionParticipacion } from './seccion-participacion/seccion-participacion.component';
import { TarjetaGrafico} from '../../../features/shared/tarjeta-grafico/tarjeta-grafico.component';
import { BarraGrafico } from '../../../features/shared/tarjeta-grafico/barra-grafico/barra-grafico.component';

describe('Estadisticas', () => {
  let component: Estadisticas;
  let fixture: ComponentFixture<Estadisticas>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [
        Estadisticas,
        CabeceraPrincipalComponente,
        SeccionResumen,
        TarjetaResumen,
        SeccionParticipacion,
        CabeceraSeccionComponente,
        TarjetaGrafico,
        BarraGrafico
      ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(Estadisticas);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
