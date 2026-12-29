import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';

// Importar el componente de activación de cuenta
import { ActivarCuenta } from './auth/activar-cuenta/activar-cuenta.component';

// Importar el componente Login
import {Login} from './auth/login/login.component';

//Importar las partes de Usuario y Administrador
import { MainLayout } from './layouts/main-layout/main-layout.component';

//Importar los componentes de la parte de Usuario
import { Inicio } from './features/usuario/inicio/inicio.component';
import { Tareas } from './features/usuario/tareas/tareas.component';
import { MisTareas } from './features/usuario/mis-tareas/mis-tareas.component';
import { Perfil } from './features/usuario/perfil/perfil.component';
import { Historial } from './features/admin/historial/historial.component';

//Importar los componentes de la parte de Administrador
import { Dashboard } from './features/admin/dashboard/dashboard.component';
import { TareasAdmin } from './features/admin/tareas-admin/tareas-admin.component';
import { Participantes } from './features/admin/participantes/participantes.component';
import { FichaParticipante } from './features/admin/participantes/ficha-participante/ficha-participante.component';
import { Estadisticas } from './features/admin/estadisticas/estadisticas.component';

//Importar los componentes compartidos
import { DetalleTarea } from './features/shared/info-tareas/detalle-tarea/detalle-tarea.component';

// Guards de autenticación y roles
import { authGuard } from './guards/auth.guard';
import { adminGuard } from './guards/admin.guard';
import { guestGuard } from './guards/guest.guard';

const routes: Routes = [

  //Activación de cuenta
  {path:'activar-cuenta/:token', component:ActivarCuenta},

  //Login
  {path:'login', component:Login, canActivate:[guestGuard]},

  //Rutas de la capa de Usuario
  {path:'usuario', component:MainLayout,
    canActivate:[authGuard],
    data:{modo:'usuario'},
    children:[
      {path:'inicio/:id', component:Inicio},
      {path:'tareas', component:Tareas},
      {path:'mis-tareas/:id', component:MisTareas},
      {path:'perfil/:id', component:Perfil},
      {path:'tareas/:id', component: DetalleTarea, data:{modo:'usuario'} },

      //Ruta predeterminada del usuario
      {path:'', redirectTo: 'tareas' ,pathMatch: 'full'}
    ]
  },

  //Rutas de la capa de Administrador
  {path:'admin', component:MainLayout,
    canActivate:[adminGuard],
    data:{modo:'admin'},
    children:[
      {path:'dashboard', component:Dashboard},
      {path:'historial', component:Historial},
      {path:'tareas-admin', component:TareasAdmin},
      {path:'participantes', component:Participantes},
      {path:'participantes/:id', component:FichaParticipante},
      {path:'estadisticas', component:Estadisticas},
      {path:'tareas-admin/:id', component:DetalleTarea, data:{modo:'admin'}},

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