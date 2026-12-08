import { Component } from '@angular/core';
import { Router } from '@angular/router';
import { Participante } from '../../../../models/participante.model';
import { Tarea } from '../../../../models/tarea.model';

/*---------------------- TIPOS DE INSCRIPCIÓN ---------------------- */

    // Estados posibles de la inscripción de un participante en una tarea.
    type EstadoInscripcion = 'CONFIRMADO' | 'EN ESPERA';

    // Cada inscripción contiene: [idParticipante, idTarea, estado].
    type Inscripcion = [string, string, EstadoInscripcion];

/*------------------------------------------------------------------*/

@Component({
selector: 'app-ficha-participante',
standalone: false,
templateUrl: './ficha-participante.component.html',
styleUrl: './ficha-participante.component.css',
})

export class FichaParticipante {


    /*-------- INICIAR EL COMPONENTE CON SUS MODALES OCULTOS -------- */

        /* En este caso se trata del modal para asignar una tarea a un participante
            y el modal de restablecer la contraseña del participante. De primeras 
            estarán ocultos y sólo se mostrarán si se pulsa el botón de asignar 
            tarea o el de restablecer contraseña, en el modo admin.
        */
        mostrarRestablecimientoModal: boolean = false;
        mostrarAsignarTareaModal: boolean = false;
        mostrarBajaParticipanteModal:boolean = false;
        mostrarEditarPerfil: boolean = false;
        
    /*----------------------------------------------------------------*/


    /*--------- LÓGICA PARA RECIBIR LOS DATOS DEL PARTICIPANTE --------- */

        // Participante cuyos datos estamos visualizando.
        participante!: Participante;

        // Compromiso mínimo exigido al participante.
        compromisoMin!: number;

        // Tipo de compromiso: horas o tareas.
        tipoCompromisoMin!: "horas" | "tareas";

        constructor(private router: Router) {}

        ngOnInit(): void {

            // Recuperamos el participante y los datos recibidos mediante la navegación.
            this.participante = history.state.participante;
            this.compromisoMin = history.state.compromisoMin;
            this.tipoCompromisoMin = history.state.tipoCompromisoMin;

            // Calcular el estado de la cuota.
            this.calcularEstadoCuadrilla();

            // Calcular el cumplimiento de compromisos.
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

            if (this.cumplimiento < 25) {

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


    /*------------------- LÓGICA DE TAREAS DEL PARTICIPANTE ------------------- */

        // Obtenemos las tareas en las que el participante tiene una inscripción confirmada.
        get tareasConfirmadas(): Tarea[] {

            // Filtramos las inscripciones del participante que están confirmadas.
            const idsTareas = this.inscripciones
                .filter(inscripcion =>
                    inscripcion[0] === this.participante.id &&
                    inscripcion[2] === 'CONFIRMADO'
                )
                .map(inscripcion => inscripcion[1]);

            // Recuperamos las tareas correspondientes a esos identificadores.
            return this.tareas.filter(tarea => idsTareas.includes(tarea.id));

        }

        // Obtenemos las tareas en las que el participante está en lista de espera.
        get tareasEnEspera(): Tarea[] {

            // Filtramos las inscripciones del participante que están en espera.
            const idsTareas = this.inscripciones
                .filter(inscripcion =>
                    inscripcion[0] === this.participante.id &&
                    inscripcion[2] === 'EN ESPERA'
                )
                .map(inscripcion => inscripcion[1]);

            // Recuperamos las tareas correspondientes a esos identificadores.
            return this.tareas.filter(tarea => idsTareas.includes(tarea.id));

        }

    /*------------------------------------------------------------------------*/


    /*-------------------- LÓGICA PARA EDITAR EL PERFIL --------------------- */

        // Recibimos los datos actualizados desde el modal de edición.
        guardarPerfil(participanteActualizado: Participante): void {

            // Actualizamos los datos del participante mostrado en la ficha.
            this.participante = { ...participanteActualizado };

            // Actualizamos los valores calculados que dependen de sus datos.
            this.calcularEstadoCuadrilla();
            this.calcularCumplimiento();

            // No cerramos el modal aquí.
            // El propio modal muestra el mensaje de confirmación.
        }

    /*--------------------------------------------------------------------*/


    /*-------------------- LÓGICA PARA EDITAR EL PERFIL --------------------- */

        /* Lista de tareas programadas de la persona participante. En realidad esto habrá que 
        extraerlo de la BBDD y no debería estar aquí */
        tareas: Tarea[] = [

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
                id: "BST-T-0001",
                nombre: "Montaje de escenario",
                descripcionCorta: "Montaje de la estructura central y equipos de sonido",
                descripcionLarga: 
                ` ● Montaje de un escenario de tamaño mediano y de la electrónica de sonido.
                    ● El montaje lo hará personal cualificado en montajes y electricidad.
                    ● Te encargarás de asistir al personal, ayudando en las tareas que sean necesarias y facilitando el material necesario.            
                    ● En el turno habrá una persona veterana encargada de verificar el correcto montaje y dar las instrucciones adecuadas.
                `,
                categoria: "Infraestructuras y sonido",
                imagen: 1,
                fecha: new Date(2026, 7, 5),
                horaInicio: "10:00",
                horaFin: "12:30",
                ubicacion: "Carpa de Basatiak - Plaza del Machete",
                instrucciones: 
                ` ● Acudir con ropa cómoda. En el lugar del montaje se te facilitarán equipos de protección individual
                    ● El horario de quedada es 15 minutos antes del inicio del evento
                    ● La persona encargada repartirá el trabajo según asistencia
                `,
                plazasOcupadas: 2,
                plazasMinimas: 2,
                plazasMaximas: 4,
                estado: "DISPONIBLE",
                responsable: "",
                antiguedad_min: 5,
                requisito_categoria: "Blusa/Neska",
                plazoInscripcion: new Date(2026, 7, 3, 18, 30),
                plazoDesinscripcion: new Date(2026, 7, 4, 22, 0),
                listaEsperaPosible: true,
                listaEspera: 0
            },

            {
                id: "BST-T-0002",
                nombre: "Seguridad en bajada de cuadrillas",
                descripcionCorta: "Despejar el camino y controlar que la gente no lo invada",
                descripcionLarga: 
                ` ● Escolta la comitiva de la cuadrilla a lo largo del recorrido.
                    ● Te encargarás de mantener el recorrido despejado y controlar que la gente no lo invada allí donde vaya a pasar la cuadrilla
                    ● Se asignarán zonas a cada participante, para un reparto más eficiente
                    ● Se te facilitará un silbato y un banderín
                `,
                categoria: "Seguridad",
                imagen: 4,
                fecha: new Date(2026, 7, 5),
                horaInicio: "13:00",
                horaFin: "15:00",
                ubicacion: "Carpa de Basatiak - Plaza del Machete",
                instrucciones: 
                ` ● Acudir con blusa o neska reglamentaria limpia y pañuelo al punto de encuentro
                    ● El horario de quedada es 15 minutos antes del inicio del evento
                    ● La persona encargada repartirá las zonas según asistencia
                    
                `,
                plazasOcupadas: 0,
                plazasMinimas: 2,
                plazasMaximas: 5,
                estado: "DISPONIBLE",
                responsable: "BST-P-0007",
                antiguedad_min: 4,
                requisito_categoria: "Blusa/Neska",
                plazoInscripcion: new Date(2026, 7, 3, 18, 30),
                plazoDesinscripcion: new Date(2026, 7, 4, 22, 0),
                listaEsperaPosible: true,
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
                nombre: "Reparto de bebida en txosna",
                descripcionCorta: "Servicio de tardeo y reposición",
                descripcionLarga: 
                ` ● Apoyo en la txosna de Basatiak durante el turno asignado.
                    ● Te encargarás del reparto de bebidas, reposición y mantenimiento básico del orden en la zona de servicio.
                    ● En el turno habrá una persona veterana encargada del control del dinero.
                `,
                categoria: "Servicio de bebidas",
                imagen: 5,
                fecha: new Date(2026, 7, 5),
                horaInicio: "18:00",
                horaFin: "21:30",
                ubicacion: "Txosna de Basatiak",
                instrucciones: 
                ` ● Acudir con blusa o neska reglamentaria limpia y pañuelo al punto de encuentro
                    ● El horario de quedada es 15 minutos antes del inicio del evento
                    ● La persona encargada repartirá el trabajo según asistencia
                `,
                plazasOcupadas: 4,
                plazasMinimas: 2,
                plazasMaximas: 6,
                estado: "DISPONIBLE",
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
                fecha: new Date(2026, 7, 5),
                horaInicio: "23:00",
                horaFin: "03:00",
                ubicacion: "Txosna de Basatiak",
                instrucciones: 
                ` ● Acudir con blusa o neska reglamentaria limpia y pañuelo al punto de encuentro
                    ● El horario de quedada es 15 minutos antes del inicio del evento
                    ● La persona encargada repartirá el trabajo según asistencia
                `,
                plazasOcupadas: 6,
                plazasMinimas: 2,
                plazasMaximas: 6,
                estado: "COMPLETA",
                responsable: "BST-P-0015",
                antiguedad_min: 2,
                requisito_categoria: "Blusa/Neska",
                plazoInscripcion: new Date(2026, 7, 3, 18, 30),
                plazoDesinscripcion: new Date(2026, 7, 4, 22, 0),
                listaEsperaPosible: true,
                listaEspera: 3
            },

            {
                id: "BST-T-0006",
                nombre: "Visita institucional en el ayuntamiento",
                descripcionCorta: "Recepción de la alcaldesa y lunch",
                descripcionLarga: 
                ` ● A esta tarea asistirán dos miembros de la Junta Directiva. 
                    ● Se encargarán de trasladar a la alcaldesa información sobre las actividades de la cuadrilla
                    ● No se permite la inscripción de nadie que no pertenezca a la Junta.
                `,
                categoria: "Visitas institucionales",
                imagen: 7,
                fecha: new Date(2026, 7, 5),
                horaInicio: "11:00",
                horaFin: "14:00",
                ubicacion: "Ayuntamiento",
                instrucciones: 
                ` ● Acudir con blusa o neska reglamentaria limpia y pañuelo al punto de encuentro
                    ● El horario de quedada es 15 minutos antes del inicio del evento
                    ● Antes del evento se hará un pedido de una blusa reglamentaria de Neska y un banderín como obsequio para la alcaldesa
                `,
                plazasOcupadas: 2,
                plazasMinimas: 2,
                plazasMaximas: 2,
                estado: "CANCELADA",
                responsable: "BST-P-0008",
                antiguedad_min: 5,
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


        /* Lista de inscripciones para comprobaciones. También debería sacarlo de la BBDD */
        inscripciones: Inscripcion[] = [

            // TAREA 0001 - Montaje de escenario
            // 2 confirmados, 0 en espera
            ['BST-P-0008', 'BST-T-0001', 'CONFIRMADO'],
            ['BST-P-0009', 'BST-T-0001', 'CONFIRMADO'],

            // TAREA 0002 - Seguridad en bajada de cuadrillas
            // 0 confirmados, 0 en espera

            // TAREA 0003 - Coordinación txaranga kalejira
            // 3 confirmados, 0 en espera
            ['BST-P-0006', 'BST-T-0003', 'CONFIRMADO'],
            ['BST-P-0001', 'BST-T-0003', 'CONFIRMADO'],
            ['BST-P-0002', 'BST-T-0003', 'CONFIRMADO'],

            // TAREA 0004 - Reparto de bebida en txosna
            // 4 confirmados, 0 en espera
            ['BST-P-0020', 'BST-T-0004', 'CONFIRMADO'],
            ['BST-P-0010', 'BST-T-0004', 'CONFIRMADO'],
            ['BST-P-0011', 'BST-T-0004', 'CONFIRMADO'],
            ['BST-P-0012', 'BST-T-0004', 'CONFIRMADO'],

            // TAREA 0005 - Turno nocturno en txosna
            // 6 confirmados, 3 en espera
            ['BST-P-0007', 'BST-T-0005', 'CONFIRMADO'],
            ['BST-P-0014', 'BST-T-0005', 'CONFIRMADO'],
            ['BST-P-0015', 'BST-T-0005', 'CONFIRMADO'],
            ['BST-P-0016', 'BST-T-0005', 'CONFIRMADO'],
            ['BST-P-0017', 'BST-T-0005', 'CONFIRMADO'],
            ['BST-P-0018', 'BST-T-0005', 'CONFIRMADO'],
            ['BST-P-0003', 'BST-T-0005', 'EN ESPERA'],
            ['BST-P-0004', 'BST-T-0005', 'EN ESPERA'],
            ['BST-P-0005', 'BST-T-0005', 'EN ESPERA'],

            // TAREA 0006 - Visita institucional en el ayuntamiento
            // 2 confirmados, 0 en espera
            ['BST-P-0006', 'BST-T-0006', 'CONFIRMADO'],
            ['BST-P-0022', 'BST-T-0006', 'CONFIRMADO'],

            // TAREA 0008 - Turno nocturno en txosna (6 de agosto)
            // 6 confirmados, 3 en espera
            ['BST-P-0013', 'BST-T-0008', 'CONFIRMADO'],
            ['BST-P-0014', 'BST-T-0008', 'CONFIRMADO'],
            ['BST-P-0015', 'BST-T-0008', 'CONFIRMADO'],
            ['BST-P-0016', 'BST-T-0008', 'CONFIRMADO'],
            ['BST-P-0017', 'BST-T-0008', 'CONFIRMADO'],
            ['BST-P-0018', 'BST-T-0008', 'CONFIRMADO'],
            ['BST-P-0001', 'BST-T-0008', 'EN ESPERA'],
            ['BST-P-0002', 'BST-T-0008', 'EN ESPERA'],
            ['BST-P-0006', 'BST-T-0008', 'EN ESPERA'],
            ['BST-P-0007', 'BST-T-0008', 'EN ESPERA'],

            // TAREA 0040 - Turno nocturno en txosna
            // 2 confirmados, 0 en espera
            ['BST-P-0001', 'BST-T-0040', 'CONFIRMADO'],
            ['BST-P-0022', 'BST-T-0040', 'CONFIRMADO']

        ];

    /*----------------------------------------------------------------*/  

}
