import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

// Layout
import { MainLayout } from '../../layouts/main-layout/main-layout.component';

// Componentes de usuario
import { Inicio } from './inicio/inicio.component';
import { Tareas } from './tareas/tareas.component';
import { MisTareas } from './mis-tareas/mis-tareas.component';
import { Perfil } from './perfil/perfil.component';

// Componentes compartidos
import { DetalleTarea } from '../shared/info-tareas/detalle-tarea/detalle-tarea.component';

const routes: Routes = [
  {
    path: '',
    component: MainLayout,
    data: { modo: 'usuario' },
    children: [
      {
        path: 'inicio/:id',
        component: Inicio
      },
      {
        path: 'tareas',
        component: Tareas
      },
      {
        path: 'mis-tareas/:id',
        component: MisTareas
      },
      {
        path: 'perfil/:id',
        component: Perfil
      },
      {
        path: 'tareas/:id',
        component: DetalleTarea,
        data: { modo: 'usuario' }
      },
      {
        path: '',
        redirectTo: 'inicio',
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
export class UsuarioRoutingModule { }