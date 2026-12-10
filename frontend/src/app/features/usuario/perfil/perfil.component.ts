import { Component } from '@angular/core';
import { Participante } from '../../../models/participante.model';

@Component({
  selector: 'app-perfil',
  standalone: false,
  templateUrl: './perfil.component.html',
  styleUrl: './perfil.component.css',
})

export class Perfil {

  /*---------------------- DATOS DE PRUEBA ------------------------ */

    //Datos de un participante de ejemplo para mostrar en la cabecera del perfil. 
    // En un futuro se sustituirá por datos reales de la BBDD según el participante que haya iniciado sesión.
    participante: Participante = {

      id: 'BST-P-0001',
      nombre: 'Ane',
      apellidos: 'García Mendizabal',
      categoria: 'Neska',
      email: 'ane.garcia@basatiak.eus',
      telefono: '652233654',
      fechaAlta: new Date(2022, 4, 14),
      avatar: 2,
      cuadrilla: 'Basatiak',
      rolInterno: 'Usuario/a',
      estadoCuenta: 'Cuenta activa',
      cuota: 'Al corriente',
      tareas: 2,
      numHorasCompromiso: 6

    };

  /*---------------------------------------------------------------- */
  
}
