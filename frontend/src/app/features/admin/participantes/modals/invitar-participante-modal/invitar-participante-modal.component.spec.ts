import { ComponentFixture, TestBed } from '@angular/core/testing';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { HttpErrorResponse, provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting, HttpTestingController } from '@angular/common/http/testing';
import { of, throwError } from 'rxjs';
import { vi } from 'vitest';

import { InvitarParticipanteModal } from './invitar-participante-modal.component';
import { UsuariosService } from '../../../../../services/usuarios/usuarios.service';
import { Usuario } from '../../../../../models/usuario-admin.model';

describe('InvitarParticipanteModal', () => {
  let component: InvitarParticipanteModal;
  let fixture: ComponentFixture<InvitarParticipanteModal>;
  let httpMock: HttpTestingController;

  const usuarioCreadoMock: Usuario = {
    id: 12,
    nombre: 'Irati',
    apellidos: 'Etxeberria',
    email: 'irati@cuadrilla.test',
    rol: 'miembro',
    categoria: { id: 2, nombre: 'Neska' },
    anio_ingreso: 2024,
    antiguedad: 2,
    fecha_baja: null,
    created_at: '2026-01-01T10:00:00+01:00',
  };

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [CommonModule, FormsModule],
      declarations: [InvitarParticipanteModal],
      providers: [provideHttpClient(), provideHttpClientTesting()],
    }).compileComponents();

    httpMock = TestBed.inject(HttpTestingController);
    fixture = TestBed.createComponent(InvitarParticipanteModal);
    component = fixture.componentInstance;
    fixture.detectChanges();

    httpMock.expectOne('/api/categorias').flush({
      data: [
        { id: 1, nombre: 'Blusa' },
        { id: 2, nombre: 'Neska' },
      ],
    });
    await fixture.whenStable();
  });

  afterEach(() => {
    httpMock.verify();
  });

  it('carga las categorías desde GET /api/categorias', () => {
    expect(component.categorias.length).toBe(2);
    expect(component.categoriaId).toBe(1);
  });

  it('envía POST /api/admin/usuarios y emite usuarioCreado al recibir 201', () => {
    const usuariosService = TestBed.inject(UsuariosService);
    const crearSpy = vi.spyOn(usuariosService, 'crear').mockReturnValue(of(usuarioCreadoMock));
    const emitSpy = vi.spyOn(component.usuarioCreado, 'emit');

    component.nombre = 'Irati';
    component.apellidos = 'Etxeberria';
    component.email = 'irati@cuadrilla.test';
    component.categoriaId = 2;
    component.rol = 'miembro';
    component.anioIngreso = 2024;
    component.contrasenaProvisional = 'Demo2027!';

    component.generarInvitacion(new Event('submit'));

    expect(crearSpy).toHaveBeenCalledWith({
      nombre: 'Irati',
      apellidos: 'Etxeberria',
      email: 'irati@cuadrilla.test',
      rol: 'miembro',
      categoria_id: 2,
      anio_ingreso: 2024,
      contrasena_provisional: 'Demo2027!',
    });
    expect(component.mostrarResultado).toBe(true);
    expect(emitSpy).toHaveBeenCalledWith(usuarioCreadoMock);
  });

  it('muestra errores de validación 422 al fallar el alta', () => {
    const usuariosService = TestBed.inject(UsuariosService);
    vi.spyOn(usuariosService, 'crear').mockReturnValue(
      throwError(
        () =>
          new HttpErrorResponse({
            status: 422,
            error: {
              errors: { email: ['El correo electrónico ya está registrado.'] },
            },
          })
      )
    );

    component.nombre = 'Irati';
    component.apellidos = 'Etxeberria';
    component.email = 'duplicado@cuadrilla.test';
    component.categoriaId = 2;
    component.rol = 'miembro';
    component.anioIngreso = 2024;
    component.contrasenaProvisional = 'Demo2027!';

    component.generarInvitacion(new Event('submit'));

    expect(component.mostrarResultado).toBe(false);
    expect(component.erroresCampos['email']).toEqual([
      'El correo electrónico ya está registrado.',
    ]);
    expect(component.mensajeError).toBe('El correo electrónico ya está registrado.');
  });
});
