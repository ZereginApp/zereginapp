export interface EnlacesPaginacion {
    first: string | null;
    last: string | null;
    prev: string | null;
    next: string | null;
}

export interface MetaPaginacion {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
}

export interface RespuestaPaginada<T> {
    data: T[];
    links: EnlacesPaginacion;
    meta: MetaPaginacion;
}
