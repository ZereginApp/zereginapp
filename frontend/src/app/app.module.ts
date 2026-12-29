import { NgModule, provideBrowserGlobalErrorListeners } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { BrowserModule } from '@angular/platform-browser';
import { AppRoutingModule } from './app-routing.module';
import { App } from './app.component';
import { provideHttpClient, withInterceptors } from '@angular/common/http';
import { authInterceptor } from './interceptors/auth.interceptor';

//Importamos esto para registrar el idioma español y poder usar funciones de calendario
import { registerLocaleData } from '@angular/common';
import localeEs from '@angular/common/locales/es';

// Registrar idioma español
registerLocaleData(localeEs);

// Importar el componente de activación de cuenta
import { ActivarCuenta } from './auth/activar-cuenta/activar-cuenta.component';

// Importar el componente Login
import { Login } from './auth/login/login.component';

  // Modales del componente Login
  import { OlvidoContrasenaModal } from './auth/login/modals/olvido-contrasena-modal/olvido-contrasena-modal.component';

//Componente capa principal y sus sub-componentes
import { MainLayout } from './layouts/main-layout/main-layout.component';

  //Sub-componentes del MainLayout
  import { Sidebar } from './layouts/main-layout/components/sidebar/sidebar.component';
  import { MainNavigation } from './layouts/main-layout/components/main-navigation/main-navigation.component';
  import { Brand } from './layouts/main-layout/components/brand/brand.component';
  import { UserActions } from './layouts/main-layout/components/user-actions/user-actions.component';
  import { MobileHeader } from './layouts/main-layout/components/mobile-header/mobile-header.component';
  import { MobileFooter } from './layouts/main-layout/components/mobile-footer/mobile-footer.component';

//Componentes de Administrador
import { Historial } from './features/admin/historial/historial.component';
import { Dashboard } from './features/admin/dashboard/dashboard.component';

  //Sub-componentes de Dashboard
  import { NotificacionPush } from './features/admin/dashboard/notificacion-push/notificacion-push.component';
  import { MiembrosSinTarea } from './features/admin/dashboard/miembros-sin-tarea/miembros-sin-tarea.component';

    //Sub-componentes de MiembrosSinTarea
    import { TarjetaAsignarMiembro } from './features/admin/dashboard/miembros-sin-tarea/tarjeta-asignar-miembro/tarjeta-asignar-miembro.component';

import { TareasAdmin } from './features/admin/tareas-admin/tareas-admin.component';

  //Sub-componentes de TareasAdmin
  import { CanalAvisos } from './features/admin/tareas-admin/canal-avisos/canal-avisos.component'

  //Modales de TareasAdmin
  import { CrearEditarTareaModal } from './features/admin/tareas-admin/modals/crear-editar-tarea-modal/crear-editar-tarea-modal.component';

import { Participantes } from './features/admin/participantes/participantes.component';

  //Sub-componentes de Participantes
  import { FichaParticipante } from './features/admin/participantes/ficha-participante/ficha-participante.component';
  import { CompromisoMinimo } from './features/admin/participantes/compromiso-minimo/compromiso-minimo.component';

  //Modales de Participantes
  import { AsignarTareaModal } from './features/admin/participantes/modals/asignar-tarea-modal/asignar-tarea-modal.component';
  import { TarjetaAsignarTarea } from './features/admin/participantes/modals/asignar-tarea-modal/tarjeta-asignar-tarea/tarjeta-asignar-tarea.component';
  import { DesasignarTareaModal } from './features/admin/participantes/modals/desasignar-tarea-modal/desasignar-tarea-modal.component';
  import { MoverTareaModal } from './features/admin/participantes/modals/mover-tarea-modal/mover-tarea-modal.component';
  import { RestablecerContrasenaModal } from './features/admin/participantes/modals/restablecer-contrasena-modal/restablecer-contrasena-modal.component';
  import { BajaParticipanteModal } from './features/admin/participantes/modals/baja-participante-modal/baja-participante-modal.component';
  import { InvitarParticipanteModal } from './features/admin/participantes/modals/invitar-participante-modal/invitar-participante-modal.component';

import { Estadisticas } from './features/admin/estadisticas/estadisticas.component';

  //Sub-componentes de Estadísticas
  import { SeccionParticipacion } from './features/admin/estadisticas/seccion-participacion/seccion-participacion.component';

    //Sub-componentes de SeccionParticipacion
    import { TarjetaGrafico } from './features/shared/tarjeta-grafico/tarjeta-grafico.component';
    
      //Sub-componentes de TarjetaGrafico   
      import { BarraGrafico } from './features/shared/tarjeta-grafico/barra-grafico/barra-grafico.component';

//Componentes de Usuario
import { Inicio } from './features/usuario/inicio/inicio.component';
import { Tareas } from './features/usuario/tareas/tareas.component';
import { MisTareas } from './features/usuario/mis-tareas/mis-tareas.component';
import { Perfil } from './features/usuario/perfil/perfil.component';

  //Sub-componentes de Perfil
  import { FichaCuadrilla } from './features/usuario/perfil/ficha-cuadrilla/ficha-cuadrilla.component';
  import { AjustesPerfil } from './features/usuario/perfil/ajustes-perfil/ajustes-perfil.component';

  //Modales de Perfil
  import { CambiarContrasenaModal } from './features/usuario/perfil/modals/cambiar-contrasena-modal/cambiar-contrasena-modal.component';
  import { EditarPerfilModal } from './features/usuario/perfil/modals/editar-perfil-modal/editar-perfil-modal.component';

  //Componentes compartidos (Todos aquellos componentes que se utilizan transversalmente en más de un componente principal o sub-componente)
import { CabeceraPrincipalComponente } from './features/shared/cabecera-principal-componente/cabecera-principal-componente.component';
import { Calendario } from './features/shared/calendario/calendario.component';
import { CabeceraTarea } from './features/shared/info-tareas/cabecera-tarea/cabecera-tarea.component';
import { CabeceraParticipante } from './features/shared/cabecera-participante/cabecera-participante.component';
import { DetalleTarea } from './features/shared/info-tareas/detalle-tarea/detalle-tarea.component';

  //Sub-componentes de DetalleTarea  
  import { TarjetaParticipante } from './features/shared/info-tareas/detalle-tarea/tarjeta-participante/tarjeta-participante.component';

  //Modales de DetalleTarea  
  import { AsignarPersonaModal} from './features/shared/info-tareas/detalle-tarea/modals/asignar-persona-modal/asignar-persona-modal.component';
  import { TarjetaAsignarPersona } from './features/shared/info-tareas/detalle-tarea/modals/asignar-persona-modal/tarjeta-asignar-persona/tarjeta-asignar-persona.component';
  import { ConfirmarInscripcionTareaModal } from './features/shared/info-tareas/detalle-tarea/modals/confirmar-inscripcion-tarea-modal/confirmar-inscripcion-tarea-modal.component';
  import { CancelarReactivarTareaModal } from './features/shared/info-tareas/detalle-tarea/modals/cancelar-reactivar-tarea-modal/cancelar-reactivar-tarea-modal.component';

import { ListaTareas } from './features/shared/info-tareas/lista-tareas/lista-tareas.component';

  //Sub-componentes de ListaTareas
  import { TarjetaTarea } from './features/shared/info-tareas/lista-tareas/tarjeta-tarea/tarjeta-tarea.component';

import { CabeceraSeccionComponente } from './features/shared/cabecera-seccion-componente/cabecera-seccion-componente.component';
import { Filtros } from './features/shared/filtros/filtros.component';

  //Sub-componentes de Filtros
  import { FiltroTexto } from './features/shared/filtros/filtro-texto/filtro-texto.component';
  import { FiltrosBoton } from './features/shared/filtros/filtros-boton/filtros-boton.component';

import { SeccionTabla } from './features/shared/seccion-tabla/seccion-tabla.component';

  //Sub-componentes de SeccionTabla
  import { Tabla } from './features/shared/seccion-tabla/tabla/tabla.component';

  //Sub-componentes de Tabla  
    import { CabeceraTabla } from './features/shared/seccion-tabla/tabla/cabecera-tabla/cabecera-tabla.component';
    import { FilaTablaDashboard } from './features/shared/seccion-tabla/tabla/fila-tabla-dashboard/fila-tabla-dashboard.component';
    import { FilaTablaTareas } from './features/shared/seccion-tabla/tabla/fila-tabla-tareas/fila-tabla-tareas.component';
    import { FilaTablaParticipantes } from './features/shared/seccion-tabla/tabla/fila-tabla-participantes/fila-tabla-participantes.component';
    import { FilaTablaHistorial } from './features/shared/seccion-tabla/tabla/fila-tabla-historial/fila-tabla-historial.component';
    import { PieTabla } from './features/shared/seccion-tabla/tabla/pie-tabla/pie-tabla.component';

import { SeccionResumen } from './features/shared/seccion-resumen/seccion-resumen.component';

  //Sub-componentes de SeccionResumen
  import { TarjetaResumen } from './features/shared/seccion-resumen/tarjeta-resumen/tarjeta-resumen.component';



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
    OlvidoContrasenaModal,
    CabeceraParticipante,
    CabeceraPrincipalComponente,
    CabeceraSeccionComponente,
    Calendario,
    Filtros,
    FiltroTexto,
    FiltrosBoton,
    CabeceraTarea,
    ListaTareas,
    TarjetaTarea,
    SeccionResumen,
    TarjetaResumen,
    SeccionTabla,
    Tabla,
    CabeceraTabla,
    FilaTablaDashboard,
    FilaTablaParticipantes,
    FilaTablaTareas,
    FilaTablaHistorial,
    PieTabla,
    TarjetaGrafico,
    BarraGrafico,
    AjustesPerfil,
    FichaCuadrilla,
    MiembrosSinTarea,
    NotificacionPush,
    TarjetaAsignarMiembro,
    SeccionParticipacion,
    CanalAvisos,
    DetalleTarea,
    FichaParticipante,
    CompromisoMinimo,
    TarjetaParticipante,
    CambiarContrasenaModal,
    ConfirmarInscripcionTareaModal,
    AsignarTareaModal,
    TarjetaAsignarTarea,
    DesasignarTareaModal,
    MoverTareaModal,
    RestablecerContrasenaModal,
    BajaParticipanteModal,
    InvitarParticipanteModal,
    EditarPerfilModal,
    AsignarPersonaModal,
    TarjetaAsignarPersona,
    CrearEditarTareaModal,
    CancelarReactivarTareaModal,
    ActivarCuenta,
    Historial,
  ],
  imports: [
    BrowserModule,
    AppRoutingModule,
    FormsModule
  ],
  providers: [
    provideBrowserGlobalErrorListeners(),
    provideHttpClient(withInterceptors([authInterceptor]))
  ],
  bootstrap: [App]
})
export class AppModule { }