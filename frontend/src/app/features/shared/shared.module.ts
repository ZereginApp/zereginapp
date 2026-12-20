import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { RouterModule } from '@angular/router';

// Cabeceras
import { CabeceraParticipanteModule } from './cabecera-participante/cabecera-participante.module';
import { CabeceraPrincipalComponente } from './cabecera-principal-componente/cabecera-principal-componente.component';
import { CabeceraSeccionComponente } from './cabecera-seccion-componente/cabecera-seccion-componente.component';

// Calendario
import { Calendario } from './calendario/calendario.component';

// Filtros
import { Filtros } from './filtros/filtros.component';
import { FiltroTexto } from './filtros/filtro-texto/filtro-texto.component';
import { FiltrosBoton } from './filtros/filtros-boton/filtros-boton.component';

// Información de tareas
import { CabeceraTarea } from './info-tareas/cabecera-tarea/cabecera-tarea.component';
import { ListaTareas } from './info-tareas/lista-tareas/lista-tareas.component';
import { TarjetaTarea } from './info-tareas/lista-tareas/tarjeta-tarea/tarjeta-tarea.component';
import { DetalleTarea } from './info-tareas/detalle-tarea/detalle-tarea.component';
import { TarjetaParticipante } from './info-tareas/detalle-tarea/tarjeta-participante/tarjeta-participante.component';

// Modales de detalle de tarea
import { AsignarPersonaModal } from './info-tareas/detalle-tarea/modals/asignar-persona-modal/asignar-persona-modal.component';
import { TarjetaAsignarPersona } from './info-tareas/detalle-tarea/modals/asignar-persona-modal/tarjeta-asignar-persona/tarjeta-asignar-persona.component';
import { ConfirmarInscripcionTareaModal } from './info-tareas/detalle-tarea/modals/confirmar-inscripcion-tarea-modal/confirmar-inscripcion-tarea-modal.component';
import { CancelarReactivarTareaModal } from './info-tareas/detalle-tarea/modals/cancelar-reactivar-tarea-modal/cancelar-reactivar-tarea-modal.component';

// Resumen
import { SeccionResumen } from './seccion-resumen/seccion-resumen.component';
import { TarjetaResumen } from './seccion-resumen/tarjeta-resumen/tarjeta-resumen.component';

// Tablas
import { SeccionTabla } from './seccion-tabla/seccion-tabla.component';
import { Tabla } from './seccion-tabla/tabla/tabla.component';
import { CabeceraTabla } from './seccion-tabla/tabla/cabecera-tabla/cabecera-tabla.component';
import { FilaTablaDashboard } from './seccion-tabla/tabla/fila-tabla-dashboard/fila-tabla-dashboard.component';
import { FilaTablaTareas } from './seccion-tabla/tabla/fila-tabla-tareas/fila-tabla-tareas.component';
import { FilaTablaParticipantes } from './seccion-tabla/tabla/fila-tabla-participantes/fila-tabla-participantes.component';
import { FilaTablaHistorial } from './seccion-tabla/tabla/fila-tabla-historial/fila-tabla-historial.component';
import { PieTabla } from './seccion-tabla/tabla/pie-tabla/pie-tabla.component';

// Gráficos
import { TarjetaGrafico } from './tarjeta-grafico/tarjeta-grafico.component';
import { BarraGrafico } from './tarjeta-grafico/barra-grafico/barra-grafico.component';

// Modales de admin utilizados también en shared
import { CrearEditarTareaModal } from '../admin/tareas-admin/modals/crear-editar-tarea-modal/crear-editar-tarea-modal.component';
import { DesasignarTareaModal } from '../admin/participantes/modals/desasignar-tarea-modal/desasignar-tarea-modal.component';
import { MoverTareaModal } from '../admin/participantes/modals/mover-tarea-modal/mover-tarea-modal.component';
import { TarjetaAsignarTarea } from '../admin/participantes/modals/asignar-tarea-modal/tarjeta-asignar-tarea/tarjeta-asignar-tarea.component';
import { EditarPerfilModal } from '../usuario/perfil/modals/editar-perfil-modal/editar-perfil-modal.component';

@NgModule({
  declarations: [
    CabeceraPrincipalComponente,
    CabeceraSeccionComponente,
    Calendario,
    Filtros,
    FiltroTexto,
    FiltrosBoton,
    CabeceraTarea,
    ListaTareas,
    TarjetaTarea,
    DetalleTarea,
    TarjetaParticipante,
    AsignarPersonaModal,
    TarjetaAsignarPersona,
    ConfirmarInscripcionTareaModal,
    CancelarReactivarTareaModal,
    SeccionResumen,
    TarjetaResumen,
    SeccionTabla,
    Tabla,
    CabeceraTabla,
    FilaTablaDashboard,
    FilaTablaTareas,
    FilaTablaParticipantes,
    FilaTablaHistorial,
    PieTabla,
    TarjetaGrafico,
    BarraGrafico,
    CrearEditarTareaModal,
    DesasignarTareaModal,
    MoverTareaModal,
    TarjetaAsignarTarea,
    EditarPerfilModal
  ],
  imports: [
    CommonModule,
    FormsModule,
    RouterModule,
    CabeceraParticipanteModule
  ],
  exports: [
    CabeceraParticipanteModule,
    CabeceraPrincipalComponente,
    CabeceraSeccionComponente,
    Calendario,
    Filtros,
    FiltroTexto,
    FiltrosBoton,
    CabeceraTarea,
    ListaTareas,
    TarjetaTarea,
    DetalleTarea,
    TarjetaParticipante,
    AsignarPersonaModal,
    TarjetaAsignarPersona,
    ConfirmarInscripcionTareaModal,
    CancelarReactivarTareaModal,
    SeccionResumen,
    TarjetaResumen,
    SeccionTabla,
    Tabla,
    CabeceraTabla,
    FilaTablaDashboard,
    FilaTablaTareas,
    FilaTablaParticipantes,
    FilaTablaHistorial,
    PieTabla,
    TarjetaGrafico,
    BarraGrafico,
    CrearEditarTareaModal,
    DesasignarTareaModal,
    MoverTareaModal,
    TarjetaAsignarTarea,
    EditarPerfilModal
  ]
})
export class SharedModule { }