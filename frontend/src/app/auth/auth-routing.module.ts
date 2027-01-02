import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { ActivarCuenta } from './activar-cuenta/activar-cuenta.component';
import { Login } from './login/login.component';
import { guestGuard } from '../guards/guest.guard';

const routes: Routes = [
  {
    path: 'activar-cuenta/:token',
    component: ActivarCuenta
  },
  {
    path: 'login',
    component: Login,
    canActivate: [guestGuard]
  }
];

@NgModule({
  imports: [
    RouterModule.forChild(routes)
  ],
  exports: [
    RouterModule
  ]
})
export class AuthRoutingModule { }