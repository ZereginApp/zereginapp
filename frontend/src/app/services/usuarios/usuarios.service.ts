import { Injectable, inject } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable, map } from 'rxjs';
import { RespuestaPaginada } from '../../models/paginacion.model';
import {
  DatosCrearUsuario,
  FiltrosUsuarios,
  RespuestaUsuario,
  Usuario,
} from '../../models/usuario-admin.model';

@Injectable({
  providedIn: 'root',
})
export class UsuariosService {
  private http = inject(HttpClient);

  listar(filtros?: FiltrosUsuarios): Observable<RespuestaPaginada<Usuario>> {
    let params = new HttpParams();

    if (filtros?.buscar?.trim()) {
      params = params.set('buscar', filtros.buscar.trim());
    }

    if (filtros?.incluir_bajas !== undefined) {
      params = params.set('incluir_bajas', filtros.incluir_bajas ? '1' : '0');
    }

    if (filtros?.page !== undefined && filtros.page > 0) {
      params = params.set('page', String(filtros.page));
    }

    return this.http.get<RespuestaPaginada<Usuario>>('/api/admin/usuarios', { params });
  }

  crear(datos: DatosCrearUsuario): Observable<Usuario> {
    return this.http
      .post<RespuestaUsuario>('/api/admin/usuarios', datos)
      .pipe(map((respuesta) => respuesta.data));
  }
}
