import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

import { ActivarCuenta } from './activar-cuenta/activar-cuenta.component';
import { Login } from './login/login.component';

const routes: Routes = [
  {
    path: 'activar-cuenta/:token',
    component: ActivarCuenta
  },
  {
    path: 'login',
    component: Login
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