export interface Participante {

    id: string;

    nombre: string;
    apellidos: string;

    categoria: string;

    email: string;

    // Se inicializa vacío y podrá modificarse desde el perfil.
    telefono: string;

    fechaAlta: Date;

    // Se asignará cuando el participante elija un avatar.
    avatar?: number;

    cuadrilla: "Basatiak";

    rolInterno: "Usuario/a" | "Administrador/a";

    estadoCuenta:
        | ""
        | "Cuenta activa"
        | "Dado de baja"
        | "Restablecer contraseña"
        | "Invitación pendiente";

    cuota: "Al corriente" | "Pendiente pago";

    // Se actualizarán según las tareas asignadas.
    tareas: number;

    numHorasCompromiso: number;

}

// Calcular la antigüedad del participante en años.
export function calcularAntiguedad(
    participante: { fechaAlta: Date | string },
    fechaActual: Date = new Date()
): number {

    // Convertir la fecha de alta evitando problemas de zona horaria.
    const fechaAlta = participante.fechaAlta instanceof Date
        ? participante.fechaAlta
        : (() => {
            const [anyo, mes, dia] = participante.fechaAlta.split('-').map(Number);
            return new Date(anyo, mes - 1, dia);
        })();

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