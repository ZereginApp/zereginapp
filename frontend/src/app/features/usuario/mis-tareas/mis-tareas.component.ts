import { Component, Input } from '@angular/core';
import { Tarea } from '../../../models/tarea.model';

@Component({
  selector: 'app-mis-tareas',
  standalone: false,
  templateUrl: './mis-tareas.component.html',
  styleUrl: './mis-tareas.component.css',
})

export class MisTareas {

    /*------ LÓGICA PARA CALCULAR EL CUMPLIMIENTO DEL COMPROMISO ----- */

        comentario: string = "";
        tipoCompromisoMin: "horas" | "tareas" = "horas";
    
        /*Estos datos hay que descargarlos de la BBDD o calcularlos*/
        horasCompromiso: number = 6;
        compromisoMin: number = 5;
        cumplimientoCompromiso: number = 0;
        color: "" | "azul" | "rojo" | "verde" | "naranja" | "gris" = "";

        ngOnInit() {

            if (this.tipoCompromisoMin === "horas") {

                this.cumplimientoCompromiso = (this.horasCompromiso / this.compromisoMin) * 100;

            } else if (this.tipoCompromisoMin === "tareas") {

                // Contamos las tareas confirmadas o finalizadas.
                const tareasCompletadas = this.misTareas.filter(
                    tarea => tarea.estado === "CONFIRMADA" || tarea.estado === "FINALIZADA"
                ).length;

                // Calculamos el porcentaje de cumplimiento.
                this.cumplimientoCompromiso = (tareasCompletadas / this.compromisoMin) * 100;

            }

            if(this.cumplimientoCompromiso < 25 ) {

                this.comentario = "Compromiso inexistente";
                this.color = "rojo";

            } else if (this.cumplimientoCompromiso >= 25 && this.cumplimientoCompromiso < 50) {

                this.comentario = "Bajo compromiso";
                this.color = "naranja";

            } else if (this.cumplimientoCompromiso >= 50 && this.cumplimientoCompromiso < 75) {

                this.comentario = "Aún le falta";
                this.color = "azul";

            } else if (this.cumplimientoCompromiso >= 75 && this.cumplimientoCompromiso < 100) {

                this.comentario = "Cerca de cumplimiento";
                this.color = "verde";

            } else if (this.cumplimientoCompromiso >= 100) {

                this.comentario = "Compromiso cumplido";
                this.color = "verde";

            }

        }

    /*---------------------------------------------------------------- */


    /*---------------------- DATOS DE PRUEBA ------------------------ */

        // Lista de tareas programadas para el día 5 de agosto de 2026.    
        misTareas: Tarea[] = [

            {
                id: "BST-T-0000",
                nombre: "Asamblea informativa e instrucciones",
                descripcionCorta: "Instrucciones y normas de seguridad para voluntarios",
                descripcionLarga: 
                `   ● Se trata de una quedada para dar la bienvenida a los miembros nuevos y que nos conozcamos todos.
                    ● Alguien de la Junta Directiva explicará a todos los participantes la forma de organización durante las fiestas
                    ● Se hará también una presentación de todas las tareas planificadas y se explicarán los requisitos de cada una y cómo llevarla a cabo. 
                `,
                categoria: "Asamblea",
                imagen: 0,
                fecha: new Date(2026, 7, 4),
                horaInicio: "11:00",
                horaFin: "12:00",
                ubicacion: "Local de Basatiak",
                instrucciones: 
                `   ● El horario de quedada es 15 minutos antes del inicio del evento
                    ● Se solicita asistencia de todos los miembros de la cuadrilla
                `,
                plazasOcupadas: 0,
                plazasMinimas: 2,
                plazasMaximas: 28,
                estado: "FINALIZADA",
                responsable: "BST-P-0022",
                antiguedad_min: 0,
                requisito_categoria: "Blusa/Neska",
                plazoInscripcion: new Date(2026, 7, 2, 18, 30),
                plazoDesinscripcion: new Date(2026, 7, 3, 12, 0),
                listaEsperaPosible: false,
                listaEspera: 0
            },

            {
                id: "BST-T-0003",
                nombre: "Coordinación txaranga kalejira",
                descripcionCorta: "Recorrido por el Casco Viejo con txaranga",
                descripcionLarga: 
                `   ● Recepción a los miembros de la txaranga y guía a lo largo del casco viejo.
                    ● Algunos miembros se encargarán de guiar a la txaranga y otros de despejar el recorrido.
                    ● En el turno habrá una persona veterana que asignará el reparto de trabajo.
                    ● Se te facilitará un silbato y un banderín
                `,
                categoria: "Música y espectáculos",
                imagen: 3,
                fecha: new Date(2026, 7, 5),
                horaInicio: "12:00",
                horaFin: "14:00",
                ubicacion: "Carpa de Basatiak - Plaza del Machete",
                instrucciones: 
                `   ● Acudir con blusa o neska reglamentaria limpia y pañuelo al punto de encuentro
                    ● El horario de quedada es 15 minutos antes del inicio del evento
                    ● La persona encargada repartirá el trabajo según asistencia
                `,
                plazasOcupadas: 3,
                plazasMinimas: 2,
                plazasMaximas: 5,
                estado: "DISPONIBLE",
                responsable: "",
                antiguedad_min: 2,
                requisito_categoria: "Blusa/Neska",
                plazoInscripcion: new Date(2026, 7, 3, 18, 30),
                plazoDesinscripcion: new Date(2026, 7, 4, 22, 0),
                listaEsperaPosible: true,
                listaEspera: 0
            },

            {
                id: "BST-T-0008",
                nombre: "Turno nocturno en txosna",
                descripcionCorta: "Atención barra de madrugada",
                descripcionLarga: 
                `   ● Apoyo en la txosna de Basatiak durante el turno asignado.
                    ● Te encargarás del reparto de bebidas, reposición y mantenimiento básico del orden en la zona de servicio.
                    ● En el turno habrá una persona veterana encargada del control del dinero.
                `,
                categoria: "Servicio de bebidas",
                imagen: 6,
                fecha: new Date(2026, 7, 6),
                horaInicio: "23:00",
                horaFin: "03:00",
                ubicacion: "Txosna de Basatiak",
                instrucciones: 
                `   ● Acudir con blusa o neska reglamentaria limpia y pañuelo al punto de encuentro
                    ● El horario de quedada es 15 minutos antes del inicio del evento
                    ● La persona encargada repartirá el trabajo según asistencia
                `,
                plazasOcupadas: 6,
                plazasMinimas: 2,
                plazasMaximas: 6,
                estado: "ESPERA",
                responsable: "BST-P-0015",
                antiguedad_min: 2,
                requisito_categoria: "Blusa/Neska",
                plazoInscripcion: new Date(2026, 7, 4, 18, 30),
                plazoDesinscripcion: new Date(2026, 7, 5, 22, 0),
                listaEsperaPosible: true,
                listaEspera: 3
            },

            {
                id: "BST-T-0040",
                nombre: "Reparto de bebida en txosna (Fin de fiestas)",
                descripcionCorta: "Servicio de tardeo y reposición",
                descripcionLarga: 
                `   ● Apoyo en la txosna de Basatiak durante el turno asignado.
                    ● Te encargarás del reparto de bebidas, reposición y mantenimiento básico del orden en la zona de servicio.
                    ● En el turno habrá una persona veterana encargada del control del dinero.
                `,
                categoria: "Servicio de bebidas",
                imagen: 5,
                fecha: new Date(2026, 7, 9),
                horaInicio: "18:00",
                horaFin: "21:30",
                ubicacion: "Txosna de Basatiak",
                instrucciones: 
                `   ● Acudir con blusa o neska reglamentaria limpia y pañuelo al punto de encuentro
                    ● El horario de quedada es 15 minutos antes del inicio del evento
                    ● La persona encargada repartirá el trabajo según asistencia
                `,
                plazasOcupadas: 2,
                plazasMinimas: 2,
                plazasMaximas: 6,
                estado: "CONFIRMADA",
                responsable: "BST-P-0001",
                antiguedad_min: 2,
                requisito_categoria: "Blusa/Neska",
                plazoInscripcion: new Date(2026, 7, 7, 18, 30),
                plazoDesinscripcion: new Date(2026, 7, 8, 22, 0),
                listaEsperaPosible: true,
                listaEspera: 0
            },

        ];
        
    /*--------------------------------------------------------------- */

}
