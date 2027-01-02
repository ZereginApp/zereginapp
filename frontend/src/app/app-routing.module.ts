import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { authGuard } from './guards/auth.guard';
import { adminGuard } from './guards/admin.guard';

const routes: Routes = [

  // Redirección inicial al login
  {
    path: '',
    redirectTo: 'login',
    pathMatch: 'full'
  },

  // Lazy Loading del módulo de usuario
  {
    path: 'usuario',
    canActivate: [authGuard],
    loadChildren: () =>
      import('./features/usuario/usuario.module')
        .then(m => m.UsuarioModule)
  },

  // Lazy Loading del módulo de administrador
  {
    path: 'admin',
    canActivate: [adminGuard],
    loadChildren: () =>
      import('./features/admin/admin.module')
        .then(m => m.AdminModule)
  },

  // Lazy Loading del módulo de autenticación
  {
    path: '',
    loadChildren: () =>
      import('./auth/auth.module')
        .then(m => m.AuthModule)
  },

  // Redirección para rutas inexistentes
  {
    path: '**',
    redirectTo: 'login'
  }
];

@NgModule({
  imports: [
    RouterModule.forRoot(routes)
  ],
  exports: [
    RouterModule
  ]
})
export class AppRoutingModule { }
