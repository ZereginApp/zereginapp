import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { map } from 'rxjs';
import { Auth } from '../services/auth/auth.service';

export const adminGuard: CanActivateFn = () => {
  const auth = inject(Auth);
  const router = inject(Router);

  return auth.cargarSesionActual().pipe(
    map((usuario) => {
      if (!usuario) {
        return router.createUrlTree(['/login']);
      }
      if (usuario.rol === 'admin') {
        return true;
      }
      return router.createUrlTree(['/usuario/tareas']);
    })
  );
};

