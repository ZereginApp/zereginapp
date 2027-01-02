import { Rol, UsuarioActual } from './usuario-actual.model';

export interface Usuario extends UsuarioActual {
    fecha_baja: string | null;
    created_at: string;
}

export interface DatosCrearUsuario {
    nombre: string;
    apellidos: string;
    email: string;
    rol: Rol;
    categoria_id: number;
    anio_ingreso: number;
    contrasena_provisional: string;
}

export interface FiltrosUsuarios {
    buscar?: string;
    incluir_bajas?: boolean;
    page?: number;
}

export interface RespuestaUsuario {
    data: Usuario;
}

export interface TipoTarea {
    id: number;
    nombre: string;
}
