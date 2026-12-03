import { ComponentFixture, TestBed } from '@angular/core/testing';

import { CabeceraPrincipalComponente } from '../../../features/shared/cabecera-principal-componente/cabecera-principal-componente.component';
import { CabeceraSeccionComponente } from '../../../features/shared/cabecera-seccion-componente/cabecera-seccion-componente.component';
import { Participantes } from './participantes.component';
import { SeccionResumen } from '../../../features/shared/seccion-resumen/seccion-resumen.component';
import { TarjetaResumen } from '../../../features/shared/seccion-resumen/tarjeta-resumen/tarjeta-resumen.component';
import { SeccionTabla } from '../../../features/shared/seccion-tabla/seccion-tabla.component';
import { Tabla } from '../../../features/shared/seccion-tabla/tabla/tabla.component';
import { CabeceraTabla } from '../../../features/shared/seccion-tabla/tabla/cabecera-tabla/cabecera-tabla.component';
import { FilaTablaParticipantes } from '../../../features/shared/seccion-tabla/tabla/fila-tabla-participantes/fila-tabla-participantes.component';
import { PieTabla } from '../../../features/shared/seccion-tabla/tabla/pie-tabla/pie-tabla.component';
import { Filtros } from '../../../features/shared/filtros/filtros.component';
import { FiltroTexto } from '../../../features/shared/filtros/filtro-texto/filtro-texto.component';
import { FiltrosBoton } from '../../../features/shared/filtros/filtros-boton/filtros-boton.component';
import { CabeceraParticipante } from '../../../features/shared/cabecera-participante/cabecera-participante.component';
import { CompromisoMinimo } from './compromiso-minimo/compromiso-minimo.component';

describe('Participantes', () => {
  let component: Participantes;
  let fixture: ComponentFixture<Participantes>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [
        Participantes,
        CabeceraPrincipalComponente,
        CabeceraSeccionComponente,
        SeccionResumen,
        TarjetaResumen,
        SeccionTabla,
        Tabla,
        Filtros,
        FiltroTexto,
        FiltrosBoton,
        CabeceraParticipante,
        CabeceraTabla,
        FilaTablaParticipantes,
        PieTabla,
        CompromisoMinimo
      ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(Participantes);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
