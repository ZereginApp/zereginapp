import { ComponentFixture, TestBed } from '@angular/core/testing';
import { CommonModule } from '@angular/common';
import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting, HttpTestingController } from '@angular/common/http/testing';
import { provideRouter } from '@angular/router';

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
import { Usuario } from '../../../models/usuario-admin.model';

describe('Participantes', () => {
  let component: Participantes;
  let fixture: ComponentFixture<Participantes>;
  let httpMock: HttpTestingController;

  const usuariosMock: Usuario[] = [
    {
      id: 1,
      nombre: 'Marta',
      apellidos: 'Gómez',
      email: 'admin@cuadrilla.test',
      rol: 'admin',
      categoria: { id: 1, nombre: 'Blusa' },
      anio_ingreso: 2012,
      antiguedad: 14,
      fecha_baja: null,
      created_at: '2026-01-01T10:00:00+01:00',
    },
    {
      id: 2,
      nombre: 'Ane',
      apellidos: 'García',
      email: 'ane@cuadrilla.test',
      rol: 'miembro',
      categoria: { id: 2, nombre: 'Neska' },
      anio_ingreso: 2020,
      antiguedad: 6,
      fecha_baja: null,
      created_at: '2026-01-01T10:00:00+01:00',
    },
  ];

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [CommonModule],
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
        CompromisoMinimo,
      ],
      providers: [provideHttpClient(), provideHttpClientTesting(), provideRouter([])],
    }).compileComponents();

    httpMock = TestBed.inject(HttpTestingController);
    fixture = TestBed.createComponent(Participantes);
    component = fixture.componentInstance;
  });

  afterEach(() => {
    httpMock.verify();
  });

  it('carga categorías y miembros reales desde la API al iniciar', async () => {
    fixture.detectChanges();

    const reqCategorias = httpMock.expectOne('/api/categorias');
    reqCategorias.flush({
      data: [
        { id: 1, nombre: 'Blusa' },
        { id: 2, nombre: 'Neska' },
      ],
    });

    const reqUsuarios = httpMock.expectOne(
      (r) =>
        r.url === '/api/admin/usuarios' &&
        r.params.get('incluir_bajas') === '0' &&
        r.params.get('page') === '1'
    );
    reqUsuarios.flush({
      data: usuariosMock,
      links: { first: null, last: null, prev: null, next: null },
      meta: { current_page: 1, last_page: 1, per_page: 20, total: 2 },
    });

    await fixture.whenStable();
    fixture.detectChanges();

    expect(component.categorias.length).toBe(2);
    expect(component.participantesFiltrados.length).toBe(2);
    expect(component.participantesFiltrados[0].id).toBe('1');
    expect(component.meta.total).toBe(2);
  });

  it('vuelve a consultar con incluir_bajas=1 al seleccionar el filtro Con bajas', async () => {
    fixture.detectChanges();

    httpMock.expectOne('/api/categorias').flush({ data: [] });
    httpMock
      .expectOne((r) => r.url === '/api/admin/usuarios' && r.params.get('incluir_bajas') === '0')
      .flush({
        data: usuariosMock,
        links: { first: null, last: null, prev: null, next: null },
        meta: { current_page: 1, last_page: 1, per_page: 20, total: 2 },
      });

    component.alSeleccionarFiltro('Con bajas');

    const reqConBajas = httpMock.expectOne(
      (r) => r.url === '/api/admin/usuarios' && r.params.get('incluir_bajas') === '1'
    );
    reqConBajas.flush({
      data: usuariosMock,
      links: { first: null, last: null, prev: null, next: null },
      meta: { current_page: 1, last_page: 1, per_page: 20, total: 2 },
    });

    await fixture.whenStable();
    expect(component.incluirBajas).toBe(true);
  });
});
