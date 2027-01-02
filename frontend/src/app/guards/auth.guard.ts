import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { map } from 'rxjs';
import { Auth } from '../services/auth/auth.service';

export const authGuard: CanActivateFn = () => {
  const auth = inject(Auth);
  const router = inject(Router);

  return auth.cargarSesionActual().pipe(
    map((usuario) => (usuario ? true : router.createUrlTree(['/login'])))
  );
};

