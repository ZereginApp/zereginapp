import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

// Layout
import { MainLayout } from '../../layouts/main-layout/main-layout.component';

// Componentes de administrador
import { Dashboard } from './dashboard/dashboard.component';
import { Historial } from './historial/historial.component';
import { TareasAdmin } from './tareas-admin/tareas-admin.component';
import { Participantes } from './participantes/participantes.component';
import { FichaParticipante } from './participantes/ficha-participante/ficha-participante.component';
import { Estadisticas } from './estadisticas/estadisticas.component';

// Componentes compartidos
import { DetalleTarea } from '../shared/info-tareas/detalle-tarea/detalle-tarea.component';

const routes: Routes = [
  {
    path: '',
    component: MainLayout,
    data: { modo: 'admin' },
    children: [
      { path: 'dashboard', component: Dashboard },
      { path: 'historial', component: Historial },
      { path: 'tareas-admin', component: TareasAdmin },
      { path: 'participantes', component: Participantes },
      { path: 'participantes/:id', component: FichaParticipante },
      { path: 'estadisticas', component: Estadisticas },
      {
        path: 'tareas-admin/:id',
        component: DetalleTarea,
        data: { modo: 'admin' }
      },
      {
        path: '',
        redirectTo: 'dashboard',
        pathMatch: 'full'
      }
    ]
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
export class AdminRoutingModule { }