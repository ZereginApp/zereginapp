export interface Participante {

    id: string;
    nombre: string;
    apellidos: string;

    categoria: "" | "Blusa" | "Neska";

    email: string;

    /* El teléfono es opcional. Lo introducirá o no el usuario desde la edición de su perfil */
    telefono?: string;

    fechaAlta: Date;

    /* El avatar es opcional. Lo elegirá o no el usuario desde la edición de su perfil */    
    avatar?: number;

    cuadrilla: "Basatiak";

    rolInterno: "Usuario/a" | "Administrador/a";


    /* Este estado se tendrá que actualizar en función de las acciones del usuario. 
       - Cuando el administrador lo invita, se inicializará como "Invitación pendiente" 
       - Cuando acepta la invitación, se modifica a Cuenta activa
       - Cuando pida restablecer contraseña, se volverá a modificar
       - Puede añadirse un cuarto estado, "Cuenta inactiva", cuando el usuario lleve más de 6 meses sin entrar, por ejemplo.
    */    
    estadoCuenta: "" | "Cuenta activa" | "Restablecer contraseña" | "Invitación pendiente";

    cuota: "Al corriente" | "Pendiente pago";


    /* Estos dos parámetros deben ser actualizados según las tareas asignadas y las horas de duración de cada tarea */
    tareas: number;
    
    numHorasCompromiso: number;

}


// Calcula la antigüedad del participante en años.
export function calcularAntiguedad(participante: Participante): number {

    const fechaAlta = new Date(participante.fechaAlta);
    const fechaActual = new Date();

    let antiguedad = fechaActual.getFullYear() - fechaAlta.getFullYear();

    const aniversarioPendiente =
        fechaActual.getMonth() < fechaAlta.getMonth() ||
        (
            fechaActual.getMonth() === fechaAlta.getMonth() &&
            fechaActual.getDate() < fechaAlta.getDate()
        );

    if (aniversarioPendiente) {
        antiguedad--;
    }

    return antiguedad;
}