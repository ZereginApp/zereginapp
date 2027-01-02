import { TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting, HttpTestingController } from '@angular/common/http/testing';

import { CatalogosService } from './catalogos.service';

describe('CatalogosService', () => {
  let service: CatalogosService;
  let httpMock: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()],
    });
    service = TestBed.inject(CatalogosService);
    httpMock = TestBed.inject(HttpTestingController);
  });

  afterEach(() => {
    httpMock.verify();
  });

  it('obtiene el listado de categorías desde GET /api/categorias', () => {
    const categoriasMock = [
      { id: 1, nombre: 'Blusa' },
      { id: 2, nombre: 'Neska' },
    ];

    service.listarCategorias().subscribe((categorias) => {
      expect(categorias).toEqual(categoriasMock);
    });

    const req = httpMock.expectOne('/api/categorias');
    expect(req.request.method).toBe('GET');
    req.flush({ data: categoriasMock });
  });

  it('obtiene el listado de tipos de tarea desde GET /api/tipos-tarea', () => {
    const tiposMock = [{ id: 1, nombre: 'Barra' }];

    service.listarTiposTarea().subscribe((tipos) => {
      expect(tipos).toEqual(tiposMock);
    });

    const req = httpMock.expectOne('/api/tipos-tarea');
    expect(req.request.method).toBe('GET');
    req.flush({ data: tiposMock });
  });
});
