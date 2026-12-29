import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { UsuarioActual, CredencialesLogin, RespuestaUsuarioActual } from '../../models/usuario-actual.model';
import { BehaviorSubject, Observable, of, switchMap, map, tap, catchError, finalize } from 'rxjs';

@Injectable({
  providedIn: 'root',
})
export class Auth {
  private http = inject(HttpClient);

  private usuarioSubject = new BehaviorSubject<UsuarioActual | null>(null);

  private sesion_comprobada = false;

  getUsuarioActual() {
    return this.usuarioSubject.value;
  }

  estaAutenticado() {
    return this.getUsuarioActual() !== null;
  }

  esAdmin() {
    return this.getUsuarioActual()?.rol === 'admin';
  }

  limpiarSesionLocal() {
    this.usuarioSubject.next(null);
    this.sesion_comprobada = true;
  }

  iniciarSesion(credenciales: CredencialesLogin): Observable<UsuarioActual> {
    return this.http.get('/sanctum/csrf-cookie').pipe(
      switchMap(() =>
        this.http.post<RespuestaUsuarioActual>('/api/login', credenciales)
      ),
      map((respuesta) => respuesta.data),
      tap((usuario) => {
        this.usuarioSubject.next(usuario);
        this.sesion_comprobada = true;
      })
    );
  }

  cargarSesionActual():Observable<UsuarioActual | null>{
    if (this.sesion_comprobada){
      return of(this.getUsuarioActual());
    } else {
      return this.http.get<RespuestaUsuarioActual>('/api/yo').pipe(
        map((respuesta) => respuesta.data),
        tap((usuario) => {
          this.usuarioSubject.next(usuario);
          this.sesion_comprobada = true;
        }),
        catchError(() => {
          this.limpiarSesionLocal();
          return of(null)
        })
      );
    }
  }

  cerrarSesion():Observable<void>{
    return this.http.post<void>('/api/logout', {}).pipe(
      finalize(() => this.limpiarSesionLocal())
    );
  }

  rutaInicioPorRol(): string{
    if (this.esAdmin()) {
      return '/admin/dashboard'
    } else {
      return '/usuario/tareas'
    }
  }

}
