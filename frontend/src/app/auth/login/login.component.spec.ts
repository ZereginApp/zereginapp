import { ComponentFixture, TestBed } from '@angular/core/testing';
import { FormsModule } from '@angular/forms';
import { HttpErrorResponse, provideHttpClient } from '@angular/common/http';
import { Router } from '@angular/router';
import { of, throwError } from 'rxjs';
import { vi } from 'vitest';

import { Login } from './login.component';
import { Auth } from '../../services/auth/auth.service';
import { UsuarioActual } from '../../models/usuario-actual.model';

describe('Login', () => {
  let component: Login;
  let fixture: ComponentFixture<Login>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [Login],
      imports: [FormsModule],
      providers: [provideHttpClient()]
    })
    .compileComponents();

    fixture = TestBed.createComponent(Login);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('envía recordar según la casilla de mantener sesión activa', () => {
    const auth = TestBed.inject(Auth);
    const router = TestBed.inject(Router);
    const usuarioMock: UsuarioActual = {
      id: 1,
      nombre: 'Ane',
      apellidos: 'Etxebarria',
      email: 'ane@cuadrilla.test',
      rol: 'miembro',
      categoria: { id: 1, nombre: 'Adulto' },
      anio_ingreso: 2020,
      antiguedad: 6,
    };
    const loginSpy = vi.spyOn(auth, 'iniciarSesion').mockReturnValue(of(usuarioMock));
    vi.spyOn(auth, 'rutaInicioPorRol').mockReturnValue('/usuario/tareas');
    vi.spyOn(router, 'navigate').mockResolvedValue(true);

    component.email = 'ane@cuadrilla.test';
    component.contrasena = 'Demo2027!';
    component.mantenerSesion = true;

    component.iniciarSesion(new Event('submit'));

    expect(loginSpy).toHaveBeenCalledWith({
      email: 'ane@cuadrilla.test',
      contrasena: 'Demo2027!',
      recordar: true,
    });
  });

  it('restablece cargando a false cuando falla el inicio de sesión', () => {
    const auth = TestBed.inject(Auth);
    vi.spyOn(auth, 'iniciarSesion').mockReturnValue(
      throwError(() => new HttpErrorResponse({ status: 422 }))
    );

    component.email = 'ane@cuadrilla.test';
    component.contrasena = 'incorrecta';

    component.iniciarSesion(new Event('submit'));

    expect(component.cargando).toBe(false);
    expect(component.mensajeError).toContain('no son correctos');
  });
});
