import { Component} from '@angular/core';
import { Router } from '@angular/router';
import { Participante } from '../../../../models/participante.model';
import { Tarea } from '../../../../models/tarea.model';

@Component({
  selector: 'app-ficha-participante',
  standalone: false,
  templateUrl: './ficha-participante.component.html',
  styleUrl: './ficha-participante.component.css',
})

export class FichaParticipante {

  /* Lista de tareas programadas de la persona participante. En realidad esto habrá que 
     extraerlo de la BBDD y no debería estar aquí 
  */
  tareasParticipante: Tarea[] = [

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
          ` ● El horario de quedada es 15 minutos antes del inicio del evento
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
          ` ● Recepción a los miembros de la txaranga y guía a lo largo del casco viejo.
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
          ` ● Acudir con blusa o neska reglamentaria limpia y pañuelo al punto de encuentro
            ● El horario de quedada es 15 minutos antes del inicio del evento
            ● La persona encargada repartirá el trabajo según asistencia
          `,
          plazasOcupadas: 3,
          plazasMinimas: 2,
          plazasMaximas: 5,
          estado: "CONFIRMADA",
          responsable: "",
          antiguedad_min: 2,
          requisito_categoria: "Blusa/Neska",
          plazoInscripcion: new Date(2026, 7, 3, 18, 30),
          plazoDesinscripcion: new Date(2026, 7, 4, 22, 0),
          listaEsperaPosible: true,
          listaEspera: 0
      },

      {
          id: "BST-T-0004",
          nombre: "Reparto de bebida en txosna (Fin de fiestas)",
          descripcionCorta: "Servicio de tardeo y reposición",
          descripcionLarga: `
            ● Apoyo en la txosna de Basatiak durante el turno asignado.
            ● Te encargarás del reparto de bebidas, reposición y mantenimiento básico del orden en la zona de servicio.
            ● En el turno habrá una persona veterana encargada del control del dinero.
          `,
          categoria: "Servicio de bebidas",
          imagen: 5,
          fecha: new Date(2026, 7, 9),
          horaInicio: "18:00",
          horaFin: "21:30",
          ubicacion: "Txosna de Basatiak",
          instrucciones: `
            ● Acudir con blusa o neska reglamentaria limpia y pañuelo al punto de encuentro
            ● El horario de quedada es 15 minutos antes del inicio del evento
            ● La persona encargada repartirá el trabajo según asistencia
          `,
          plazasOcupadas: 4,
          plazasMinimas: 2,
          plazasMaximas: 6,
          estado: "CONFIRMADA",
          responsable: "BST-P-0004",
          antiguedad_min: 2,
          requisito_categoria: "Blusa/Neska",
          plazoInscripcion: new Date(2026, 7, 3, 18, 30),
          plazoDesinscripcion: new Date(2026, 7, 4, 22, 0),
          listaEsperaPosible: true,
          listaEspera: 0
      },      

      {
          id: "BST-T-0005",
          nombre: "Turno nocturno en txosna",
          descripcionCorta: "Atención barra de madrugada",
          descripcionLarga: 
          ` ● Apoyo en la txosna de Basatiak durante el turno asignado.
            ● Te encargarás del reparto de bebidas, reposición y mantenimiento básico del orden en la zona de servicio.
            ● En el turno habrá una persona veterana encargada del control del dinero.
          `,
          categoria: "Servicio de bebidas",
          imagen: 6,
          fecha: new Date(2026, 7, 6),
          horaInicio: "23:00",
          horaFin: "03:00",
          ubicacion: "Txosna de Basatiak",
          instrucciones: `
            ● Acudir con blusa o neska reglamentaria limpia y pañuelo al punto de encuentro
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
          plazoInscripcion: new Date(2026, 7, 3, 18, 30),
          plazoDesinscripcion: new Date(2026, 7, 4, 22, 0),
          listaEsperaPosible: true,
          listaEspera: 3
      },

  ];

  /*--------- LÓGICA PARA RECIBIR UN OBJETO PARTICIPANTE ---------- */

  participante!: Participante;
  compromisoMin!: number;
  tipoCompromisoMin!: "horas" | "tareas";

  constructor(private router: Router) {}

  ngOnInit(): void {

      // Recuperar el participante recibido mediante la navegación
      this.participante = history.state.participante;
      this.compromisoMin = history.state.compromisoMin;
      this.tipoCompromisoMin = history.state.tipoCompromisoMin;

      // Calcular el estado de la cuota
      this.calcularEstadoCuadrilla();

      // Calcular el cumplimiento de compromisos
      this.calcularCumplimiento();

  }

  /*----------------------------------------------------------------*/


  /*--------- LÓGICA PARA CALCULAR EL ESTADO DE LA CUOTA ---------- */

  estadoCuadrilla: string = "";

  calcularEstadoCuadrilla(): void {

      if (this.participante.cuota == "Al corriente") {

          this.estadoCuadrilla = "Al día";

      } else {

          this.estadoCuadrilla = "Pendiente";        

      }

  }

  /*----------------------------------------------------------------*/


  /*---- LÓGICA PARA CALCULAR EL CUMPLIMIENTO DEL COMPROMISO ------ */

    cumplimiento: number = 0;
    comentario: string = "";
    color: "" | "azul" | "rojo" | "verde" | "naranja" | "gris" = "";

    calcularCumplimiento(): void {

        if (this.tipoCompromisoMin == "horas") {

            this.cumplimiento = (this.participante.numHorasCompromiso / this.compromisoMin) * 100;

        } else {

            this.cumplimiento = (this.participante.tareas / this.compromisoMin) * 100;      

        }

        if(this.cumplimiento < 25 ) {

            this.comentario = "Compromiso inexistente";
            this.color = "rojo";

        } else if (this.cumplimiento >= 25 && this.cumplimiento < 50) {

            this.comentario = "Bajo compromiso";
            this.color = "naranja";

        } else if (this.cumplimiento >= 50 && this.cumplimiento < 75) {

            this.comentario = "Aún le falta";
            this.color = "azul";

        } else if (this.cumplimiento >= 75 && this.cumplimiento < 100) {

            this.comentario = "Cerca de cumplimiento";
            this.color = "verde";

        } else if (this.cumplimiento >= 100) {

            this.comentario = "Compromiso cumplido";
            this.color = "verde";

        }

    }

  /*----------------------------------------------------------------*/


}
