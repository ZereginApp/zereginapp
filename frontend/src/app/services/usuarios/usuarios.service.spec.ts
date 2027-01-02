import { TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting, HttpTestingController } from '@angular/common/http/testing';

import { UsuariosService } from './usuarios.service';
import { RespuestaPaginada } from '../../models/paginacion.model';
import { Usuario } from '../../models/usuario-admin.model';

describe('UsuariosService', () => {
  let service: UsuariosService;
  let httpMock: HttpTestingController;

  const usuarioMock: Usuario = {
    id: 5,
    nombre: 'Ane',
    apellidos: 'García',
    email: 'ane@cuadrilla.test',
    rol: 'miembro',
    categoria: { id: 2, nombre: 'Neska' },
    anio_ingreso: 2020,
    antiguedad: 6,
    fecha_baja: null,
    created_at: '2026-01-01T10:00:00+01:00',
  };

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()],
    });
    service = TestBed.inject(UsuariosService);
    httpMock = TestBed.inject(HttpTestingController);
  });

  afterEach(() => {
    httpMock.verify();
  });

  it('envía buscar, incluir_bajas y page en GET /api/admin/usuarios', () => {
    const respuestaMock: RespuestaPaginada<Usuario> = {
      data: [usuarioMock],
      links: { first: null, last: null, prev: null, next: null },
      meta: { current_page: 2, last_page: 3, per_page: 20, total: 45 },
    };

    service
      .listar({ buscar: 'ane', incluir_bajas: true, page: 2 })
      .subscribe((respuesta) => {
        expect(respuesta.data).toEqual([usuarioMock]);
        expect(respuesta.meta.total).toBe(45);
      });

    const req = httpMock.expectOne(
      (r) =>
        r.url === '/api/admin/usuarios' &&
        r.params.get('buscar') === 'ane' &&
        r.params.get('incluir_bajas') === '1' &&
        r.params.get('page') === '2'
    );
    expect(req.request.method).toBe('GET');
    req.flush(respuestaMock);
  });

  it('envía POST /api/admin/usuarios al crear un miembro', () => {
    service
      .crear({
        nombre: 'Ane',
        apellidos: 'García',
        email: 'ane@cuadrilla.test',
        rol: 'miembro',
        categoria_id: 2,
        anio_ingreso: 2020,
        contrasena_provisional: 'Demo2027!',
      })
      .subscribe((creado) => {
        expect(creado).toEqual(usuarioMock);
      });

    const req = httpMock.expectOne('/api/admin/usuarios');
    expect(req.request.method).toBe('POST');
    expect(req.request.body.contrasena_provisional).toBe('Demo2027!');
    req.flush({ data: usuarioMock }, { status: 201, statusText: 'Created' });
  });
});
