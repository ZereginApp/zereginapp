/* ================================== calendario.service.ts ================================== */
/* Servicio creado para gestionar la lógica del calendario que se muestra en varios de los 
   componentes principales de la app y que se comparte entre ellos, para que todos tengan la 
   misma fecha seleccionada y la misma fecha actual. Permite crear botones para filtrar las
   tareas a visualizar por día.
/* =========================================================================================== */

import { Injectable } from '@angular/core';

@Injectable({providedIn: 'root'})

export class CalendarioService {

  /*-------------- LÓGICA DEL CALENDARIO --------------- */

  // Obtener la fecha actual
  /* Modificando esta linea se puede falsear para que la app piense que hoy es otro día
     Por ejemplo, si ponemos: 
       fechaActual: Date = new Date(2026,7,5);
     Va a pensar que hoy es el 5 de Agosto de 2026, y con eso podemos comprobar que identifique bien
     las tareas finalizadas (Las del día 4), o el propio día 5 de agosto como HOY en el calendario

     Si se quiere que la fecha funcione con normalidad, modificar esta linea y escribir new Date();
  */
  fechaActual: Date = new Date(2026,7,1);

  // Fechas que se mostrarán en el calendario (4 al 9 de agosto de 2026)
  fechasCalendario: Date[] = Array.from(

    { length: 6 },
    (_, i) => new Date(2026, 7, 4 + i)

  );

  // Fecha seleccionada por defecto
  // Si hoy está entre el 4 y el 9 de agosto, se selecciona automáticamente.
  // Si no, se mantiene seleccionado el 4 de agosto.
  fechaSeleccionada: Date = this.esFechaDelCalendario(this.fechaActual)
    ? this.fechaActual
    : new Date(2026,7,4);

  // Comprobar si una fecha pertenece a los días mostrados
  esFechaDelCalendario(fecha: Date): boolean {

    return this.fechasCalendario.some(dia =>
      dia.getFullYear() === fecha.getFullYear() &&
      dia.getMonth() === fecha.getMonth() &&
      dia.getDate() === fecha.getDate()
    );

  }

  // Seleccionar un día al pulsar su botón
  seleccionarFecha(fecha: Date): void {

    this.fechaSeleccionada = fecha;

  }

  // Comprobar si el día es el seleccionado
  esFechaSeleccionada(fecha: Date): boolean {

    return fecha.getFullYear() === this.fechaSeleccionada.getFullYear() &&
      fecha.getMonth() === this.fechaSeleccionada.getMonth() &&
      fecha.getDate() === this.fechaSeleccionada.getDate();

  }

  // Comprobar si el día coincide con la fecha actual
  esHoy(fecha: Date): boolean {

    return fecha.getFullYear() === this.fechaActual.getFullYear() &&
      fecha.getMonth() === this.fechaActual.getMonth() &&
      fecha.getDate() === this.fechaActual.getDate();

  }

  /*---------------------------------------------------- */

}
