import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

// Importar el componente Login
import {Login} from './auth/login/login.component';

//Importar las partes de Usuario y Administrador
import { MainLayout } from './layouts/main-layout/main-layout.component';

//Importar los componentes de la parte de Usuario
import { Inicio } from './features/usuario/inicio/inicio.component';
import { Tareas } from './features/usuario/tareas/tareas.component';
import { MisTareas } from './features/usuario/mis-tareas/mis-tareas.component';
import { Perfil } from './features/usuario/perfil/perfil.component';

//Importar los componentes de la parte de Administrador
import { Dashboard } from './features/admin/dashboard/dashboard.component';
import { TareasAdmin } from './features/admin/tareas-admin/tareas-admin.component';
import { Participantes } from './features/admin/participantes/participantes.component';
import { Estadisticas } from './features/admin/estadisticas/estadisticas.component';

const routes: Routes = [

  //Login
  {path:'login', component:Login},

  //Rutas de la capa de Usuario
  {path:'usuario', component:MainLayout,
    data:{modo:'usuario'},
    children:[
      {path:'inicio/:id', component:Inicio},
      {path:'tareas', component:Tareas},
      {path:'mis-tareas/:id', component:MisTareas},
      {path:'perfil/:id', component:Perfil},

      //Ruta predeterminada del usuario
      {path:'', redirectTo: 'inicio' ,pathMatch: 'full'}
    ]
  },

  //Rutas de la capa de Usuario
  {path:'admin', component:MainLayout,
    data:{modo:'admin'},
    children:[
      {path:'dashboard', component:Dashboard},
      {path:'tareas-admin', component:TareasAdmin},
      {path:'participantes', component:Participantes},
      {path:'estadisticas', component:Estadisticas},

      //Ruta predeterminada del usuario
      {path:'', redirectTo: 'dashboard' ,pathMatch: 'full'}
    ]
  },

  //Cualquier ruta desconocida redirige al login
  {path: '**', redirectTo:'login'}

];

@NgModule({
  imports: [RouterModule.forRoot(routes)],
  exports: [RouterModule]
})
export class AppRoutingModule { }
