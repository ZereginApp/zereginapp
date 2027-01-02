import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { map } from 'rxjs';
import { Auth } from '../services/auth/auth.service';

export const guestGuard: CanActivateFn = () => {
  const auth = inject(Auth);
  const router = inject(Router);

  return auth.cargarSesionActual().pipe(
    map((usuario) =>
      usuario ? router.createUrlTree([auth.rutaInicioPorRol()]) : true
    )
  );
};

