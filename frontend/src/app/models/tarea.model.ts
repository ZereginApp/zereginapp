export interface Tarea {

    id: string;
    nombre: string;
    descripcionCorta: string;
    descripcionLarga:string;
    categoria: "" | "Servicio de bebidas" | "Servicio de comida" | "Compras" | "Juegos y deportes" | "Orden y limpieza" | "Música y espectáculos" | "Infraestructuras y sonido" | "Seguridad" | "Visitas institucionales" | "Asamblea";
    imagen: number; /* Es el número correspondiente a la imagen que haya elegido el administrador al crear la tarea, del banco de imágenes de public/events */

    fecha: Date;
    horaInicio: string;
    horaFin: string;

    ubicacion: string;

    plazasMinimas: number;
    plazasMaximas: number;

    instrucciones:string;

    /* Esto  habrá que cambiarlo. Los estados de las tareas deberían ser "ACTIVA", "CANCELADA" y "BORRADOR". El resto son variantes de una tarea ACTIVA, que 
       se calculan en función de varios factores. Por ejemplo:
        - Una tarea DISONIBLE es una tarea ACTIVA, que tiene plazas disponibles y el usuario no se ha inscrito en ella.
        - Una tarea COMPLETA es una tarea ACTIVA, que no tiene plazas disponibles y el usuario no se ha inscrito en lista de espera.
        - Una tarea CONFIRMADA es una tarea ACTIVA, que tiene plazas disponibles, pero que el usuario ya se ha inscrito en ella con plaza en propiedad.
        - Una tarea EN ESPERA es una tarea ACTIVA, que no tiene plazas disponibles, pero que el usuario ya se ha inscrito en ella.
        - Una tarea INCOMPATIBLE es una tarea ACTIVA en la que el usuario no puede inscribirse porque no cumple los requisitos o se ha pasado el plazo.
        - Una tarea CONFLICTO es una tarea ACTIVA que tiene o no plazas disponibles, pero que el usuario no puede inscribirse en ella porque 
          ya está inscrito en otra tarea con conflicto de horario.
        - Una tarea FINALIZADA es una tarea ACTIVA, independiente de las plazas y de que el usuario se haya inscrito o no, que ya ha pasado.
       
       He dejado estos estados porque se trata de una maquetación estática en la que pruebo varios de ellos, pero habrá que cambiarlo cuando se le integre la lógica
    */

    estado: "DISPONIBLE" | "COMPLETA" | "CONFIRMADA" | "ESPERA" | "INCOMPATIBLE" | "CONFLICTO" | "CANCELADA" | "FINALIZADA" | "BORRADOR";

    responsable:string; /* Es el ID del responsable de la tarea, que habrá que calcularlo en función de los datos de la BBDD */

    antiguedad_min: number;
    requisito_categoria: "Blusa" | "Neska" | "Blusa/Neska";
    plazoInscripcion: Date;
    plazoDesinscripcion: Date;
    listaEsperaPosible: boolean;

    /* LOS SIGUIENTES NO SON PARÁMETROS DE LAS TAREAS. LOS HE METIDO EN ESTE MODELO DE DATOS PORQUE VIENEN BIEN PARA LA MAQUETACIÓN ESTÁTICA, 
       PERO EN REALIDAD HABRÁ QUE CALCULARLOS EN FUNCIÓN DE LOS DATOS DE LAS BBDD 
    */
    /* Aquí meto las plazas ocupadas como si fuese un parámetro de la tarea, pero en realidad habrá que calcularla según las inscripciones */
    plazasOcupadas: number;

    /* Aquí meto la lista de espera como si fuese un parámetro de la tarea, pero en realidad habrá que calcularla según las inscripciones */
    listaEspera: number;

}