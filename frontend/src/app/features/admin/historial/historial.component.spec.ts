import { ComponentFixture, TestBed } from '@angular/core/testing';

import { Historial } from './historial.component';
import { CabeceraPrincipalComponente } from '../../shared/cabecera-principal-componente/cabecera-principal-componente.component';
import { CabeceraSeccionComponente } from '../../shared/cabecera-seccion-componente/cabecera-seccion-componente.component';
import { SeccionTabla } from '../../shared/seccion-tabla/seccion-tabla.component';
import { Tabla } from '../../shared/seccion-tabla/tabla/tabla.component';
import { CabeceraTabla } from '../../shared/seccion-tabla/tabla/cabecera-tabla/cabecera-tabla.component';
import { FilaTablaHistorial } from '../../shared/seccion-tabla/tabla/fila-tabla-historial/fila-tabla-historial.component';
import { PieTabla } from '../../shared/seccion-tabla/tabla/pie-tabla/pie-tabla.component';
import { Filtros } from '../../shared/filtros/filtros.component';
import { FiltroTexto } from '../../shared/filtros/filtro-texto/filtro-texto.component';

describe('Historial', () => {
  let component: Historial;
  let fixture: ComponentFixture<Historial>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [
        Historial,
        CabeceraPrincipalComponente,
        CabeceraSeccionComponente,
        SeccionTabla,
        Tabla,
        CabeceraTabla,
        FilaTablaHistorial,
        PieTabla,
        Filtros,
        FiltroTexto
      ]
    }).compileComponents();

    fixture = TestBed.createComponent(Historial);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});