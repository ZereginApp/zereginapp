import { HttpErrorResponse, HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { Router } from '@angular/router';
import { catchError, throwError } from 'rxjs';
import { Auth } from '../services/auth/auth.service';

const RUTAS_SIN_REDIRECCION = ['/api/yo', '/api/login', '/api/logout'];

export const authInterceptor: HttpInterceptorFn = (req, next) => {
  const auth = inject(Auth);
  const router = inject(Router);

  return next(req).pipe(
    catchError((err: HttpErrorResponse) => {
      const esRutaExcluida = RUTAS_SIN_REDIRECCION.some((ruta) =>
        req.url.includes(ruta)
      );

      if (err.status === 401 && !esRutaExcluida) {
        auth.limpiarSesionLocal();
        router.navigate(['/login']);
      }

      return throwError(() => err);
    })
  );
};
