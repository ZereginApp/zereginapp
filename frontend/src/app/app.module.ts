import { NgModule, provideBrowserGlobalErrorListeners } from '@angular/core';
import { BrowserModule } from '@angular/platform-browser';
import { AppRoutingModule } from './app-routing.module';
import { App } from './app.component';

//Importamos esto para registrar el idioma español y poder usar funciones de calendario
import { registerLocaleData } from '@angular/common';
import localeEs from '@angular/common/locales/es';

// Registrar idioma español
registerLocaleData(localeEs);

// Importar el componente Login
import { Login } from './auth/login/login.component';
import { OlvidoContrasenaModal } from './auth/login/modals/olvido-contrasena-modal/olvido-contrasena-modal.component';

//Componente capa principal y sus sub-componentes
import { MainLayout } from './layouts/main-layout/main-layout.component';
import { Sidebar } from './layouts/main-layout/components/sidebar/sidebar.component';
import { MainNavigation } from './layouts/main-layout/components/main-navigation/main-navigation.component';
import { Brand } from './layouts/main-layout/components/brand/brand.component';
import { UserActions } from './layouts/main-layout/components/user-actions/user-actions.component';
import { MobileHeader } from './layouts/main-layout/components/mobile-header/mobile-header.component';
import { MobileFooter } from './layouts/main-layout/components/mobile-footer/mobile-footer.component';

//Componentes de Administrador
import { Dashboard } from './features/admin/dashboard/dashboard.component';
import { TareasAdmin } from './features/admin/tareas-admin/tareas-admin.component';
import { Participantes } from './features/admin/participantes/participantes.component';
import { Estadisticas } from './features/admin/estadisticas/estadisticas.component';

//Componentes de Usuario
import { Inicio } from './features/usuario/inicio/inicio.component';
import { Tareas } from './features/usuario/tareas/tareas.component';
import { MisTareas } from './features/usuario/mis-tareas/mis-tareas.component';
import { Perfil } from './features/usuario/perfil/perfil.component';

@NgModule({
  declarations: [
    App,
    MainLayout,
    Sidebar,
    MainNavigation,
    Brand,
    UserActions,
    MobileHeader,
    MobileFooter,
    Dashboard,
    TareasAdmin,
    Participantes,
    Estadisticas,
    Inicio,
    Tareas,
    MisTareas,
    Perfil,
    Login,
    OlvidoContrasenaModal

  ],
  imports: [
    BrowserModule,
    AppRoutingModule
  ],
  providers: [
    provideBrowserGlobalErrorListeners()
  ],
  bootstrap: [App]
})
export class AppModule { }