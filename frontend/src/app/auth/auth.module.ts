import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';

// Módulos
import { AuthRoutingModule } from './auth-routing.module';
import { CabeceraParticipanteModule } from '../features/shared/cabecera-participante/cabecera-participante.module';

// Activación de cuenta
import { ActivarCuenta } from './activar-cuenta/activar-cuenta.component';

// Login
import { Login } from './login/login.component';

// Modales de Login
import { OlvidoContrasenaModal } from './login/modals/olvido-contrasena-modal/olvido-contrasena-modal.component';

@NgModule({
  declarations: [
    ActivarCuenta,
    Login,
    OlvidoContrasenaModal
  ],
  imports: [
    CommonModule,
    FormsModule,
    AuthRoutingModule,
    CabeceraParticipanteModule
  ]
})
export class AuthModule { }