export type Rol = 'admin' | 'miembro';

export interface Categoria {
    id: number;
    nombre: string;
}

export interface UsuarioActual {
    id: number;
    nombre: string;
    apellidos: string;
    email: string;
    rol: Rol;
    categoria: Categoria;
    anio_ingreso: number;
    antiguedad: number;
}

export interface CredencialesLogin {
    email: string;
    contrasena: string;
    recordar?: boolean;
}

export interface RespuestaUsuarioActual {
    data: UsuarioActual;
}