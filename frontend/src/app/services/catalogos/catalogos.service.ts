import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable, map } from 'rxjs';
import { Categoria } from '../../models/usuario-actual.model';
import { TipoTarea } from '../../models/usuario-admin.model';

@Injectable({
  providedIn: 'root',
})
export class CatalogosService {
  private http = inject(HttpClient);

  listarCategorias(): Observable<Categoria[]> {
    return this.http
      .get<{ data: Categoria[] }>('/api/categorias')
      .pipe(map((respuesta) => respuesta.data));
  }

  listarTiposTarea(): Observable<TipoTarea[]> {
    return this.http
      .get<{ data: TipoTarea[] }>('/api/tipos-tarea')
      .pipe(map((respuesta) => respuesta.data));
  }
}
