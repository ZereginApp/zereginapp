import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';

// Módulos
import { SharedModule } from '../shared/shared.module';
import { LayoutsModule } from '../../layouts/layouts.module';
import { UsuarioRoutingModule } from './usuario-routing.module';

// Componentes principales
import { Inicio } from './inicio/inicio.component';
import { Tareas } from './tareas/tareas.component';
import { MisTareas } from './mis-tareas/mis-tareas.component';
import { Perfil } from './perfil/perfil.component';

// Subcomponentes de perfil
import { FichaCuadrilla } from './perfil/ficha-cuadrilla/ficha-cuadrilla.component';
import { AjustesPerfil } from './perfil/ajustes-perfil/ajustes-perfil.component';

// Modales de perfil
import { CambiarContrasenaModal } from './perfil/modals/cambiar-contrasena-modal/cambiar-contrasena-modal.component';

@NgModule({
  declarations: [
    Inicio,
    Tareas,
    MisTareas,
    Perfil,
    FichaCuadrilla,
    AjustesPerfil,
    CambiarContrasenaModal
  ],
  imports: [
    CommonModule,
    FormsModule,
    SharedModule,
    LayoutsModule,
    UsuarioRoutingModule
  ]
})
export class UsuarioModule { }