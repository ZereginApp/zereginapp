import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';

// Módulos
import { SharedModule } from '../shared/shared.module';
import { LayoutsModule } from '../../layouts/layouts.module';
import { AdminRoutingModule } from './admin-routing.module';

// Componentes principales
import { Dashboard } from './dashboard/dashboard.component';
import { Historial } from './historial/historial.component';
import { TareasAdmin } from './tareas-admin/tareas-admin.component';
import { Participantes } from './participantes/participantes.component';
import { Estadisticas } from './estadisticas/estadisticas.component';

// Subcomponentes de Dashboard
import { NotificacionPush } from './dashboard/notificacion-push/notificacion-push.component';
import { MiembrosSinTarea } from './dashboard/miembros-sin-tarea/miembros-sin-tarea.component';
import { TarjetaAsignarMiembro } from './dashboard/miembros-sin-tarea/tarjeta-asignar-miembro/tarjeta-asignar-miembro.component';

// Subcomponentes de tareas
import { CanalAvisos } from './tareas-admin/canal-avisos/canal-avisos.component';

// Subcomponentes de participantes
import { FichaParticipante } from './participantes/ficha-participante/ficha-participante.component';
import { CompromisoMinimo } from './participantes/compromiso-minimo/compromiso-minimo.component';

// Modales de participantes
import { AsignarTareaModal } from './participantes/modals/asignar-tarea-modal/asignar-tarea-modal.component';
import { RestablecerContrasenaModal } from './participantes/modals/restablecer-contrasena-modal/restablecer-contrasena-modal.component';
import { BajaParticipanteModal } from './participantes/modals/baja-participante-modal/baja-participante-modal.component';
import { InvitarParticipanteModal } from './participantes/modals/invitar-participante-modal/invitar-participante-modal.component';

// Subcomponentes de estadísticas
import { SeccionParticipacion } from './estadisticas/seccion-participacion/seccion-participacion.component';

@NgModule({
  declarations: [
    Dashboard,
    Historial,
    TareasAdmin,
    Participantes,
    Estadisticas,
    NotificacionPush,
    MiembrosSinTarea,
    TarjetaAsignarMiembro,
    CanalAvisos,
    FichaParticipante,
    CompromisoMinimo,
    AsignarTareaModal,
    RestablecerContrasenaModal,
    BajaParticipanteModal,
    InvitarParticipanteModal,
    SeccionParticipacion
  ],
  imports: [
    CommonModule,
    FormsModule,
    SharedModule,
    LayoutsModule,
    AdminRoutingModule
  ]
})
export class AdminModule { }