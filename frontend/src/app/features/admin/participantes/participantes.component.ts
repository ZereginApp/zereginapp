import { ChangeDetectorRef, Component, OnDestroy, OnInit } from '@angular/core';
import { Subject, Subscription, debounceTime, distinctUntilChanged } from 'rxjs';
import { Participante } from '../../../models/participante.model';
import { Categoria } from '../../../models/usuario-actual.model';
import { Usuario } from '../../../models/usuario-admin.model';
import { MetaPaginacion } from '../../../models/paginacion.model';
import { UsuariosService } from '../../../services/usuarios/usuarios.service';
import { CatalogosService } from '../../../services/catalogos/catalogos.service';
import { FiltradoBoton } from '../../shared/seccion-tabla/seccion-tabla.component';

type ParticipanteCensado = Participante & {
    tareas: number;
};

@Component({
  selector: 'app-participantes',
  standalone: false,
  templateUrl: './participantes.component.html',
  styleUrl: './participantes.component.css',
})

export class Participantes implements OnInit, OnDestroy {

    mostrarInvitacionModal: boolean = false;
    mostrarEliminarModal: boolean = false;

    usuarios: Usuario[] = [];
    categorias: Categoria[] = [];
    participantes: ParticipanteCensado[] = [];
    participantesFiltrados: ParticipanteCensado[] = [];

    meta: MetaPaginacion = {
        current_page: 1,
        last_page: 1,
        per_page: 20,
        total: 0,
    };

    buscar: string = '';
    incluirBajas: boolean = false;
    filtroActivo: string = 'Todas';
    cargando: boolean = false;
    mensajeError: string = '';

    private busquedaSubject = new Subject<string>();
    private suscripcionBusqueda?: Subscription;

    constructor(
        private usuariosService: UsuariosService,
        private catalogosService: CatalogosService,
        private cdr: ChangeDetectorRef
    ) {}

    ngOnInit(): void {
        this.suscripcionBusqueda = this.busquedaSubject
            .pipe(debounceTime(300), distinctUntilChanged())
            .subscribe((texto) => {
                this.buscar = texto;
                this.meta.current_page = 1;
                this.cargarUsuarios();
            });

        this.cargarCategorias();
        this.cargarUsuarios();
    }

    ngOnDestroy(): void {
        this.suscripcionBusqueda?.unsubscribe();
    }

    cargarCategorias(): void {
        this.catalogosService.listarCategorias().subscribe({
            next: (categorias) => {
                this.categorias = categorias;
                this.cdr.markForCheck();
            },
            error: () => {
                this.categorias = [];
                this.cdr.markForCheck();
            },
        });
    }

    cargarUsuarios(): void {
        this.cargando = true;
        this.mensajeError = '';

        this.usuariosService
            .listar({
                buscar: this.buscar || undefined,
                incluir_bajas: this.incluirBajas,
                page: this.meta.current_page,
            })
            .subscribe({
                next: (respuesta) => {
                    this.cargando = false;
                    this.usuarios = respuesta.data;
                    this.meta = respuesta.meta;
                    this.participantes = respuesta.data.map((u) => this.mapearAParticipante(u));
                    this.aplicarFiltroLocal();
                    this.cdr.markForCheck();
                },
                error: () => {
                    this.cargando = false;
                    this.mensajeError = 'No se ha podido cargar el listado de miembros.';
                    this.cdr.markForCheck();
                },
            });
    }

    alCambiarBusqueda(texto: string): void {
        this.busquedaSubject.next(texto);
    }

    alSeleccionarFiltro(nombre: string): void {
        this.filtroActivo = nombre;

        if (nombre === 'Con bajas') {
            if (!this.incluirBajas) {
                this.incluirBajas = true;
                this.meta.current_page = 1;
                this.cargarUsuarios();
                return;
            }
        } else if (this.incluirBajas) {
            this.incluirBajas = false;
            this.meta.current_page = 1;
            this.cargarUsuarios();
            return;
        }

        this.aplicarFiltroLocal();
    }

    cambiarPagina(pagina: number): void {
        if (pagina === this.meta.current_page) {
            return;
        }
        this.meta.current_page = pagina;
        this.cargarUsuarios();
    }

    alCrearUsuario(): void {
        this.meta.current_page = 1;
        this.cargarUsuarios();
    }

    get filtrosBoton(): FiltradoBoton[] {
        const filtrosCategorias: FiltradoBoton[] = this.categorias.map((categoria) => ({
            nombre: categoria.nombre,
            cantidad: this.participantes.filter((p) => p.categoria === categoria.nombre).length,
            color: 'text-gris-fuerte',
            tamano: 'Pequeño',
        }));

        return [
            {
                nombre: 'Todas',
                cantidad: this.meta.total,
                color: 'text-gris-fuerte',
                tamano: 'Pequeño',
            },
            ...filtrosCategorias,
            {
                nombre: 'Administradores',
                cantidad: this.totalAdministradores,
                color: 'text-gris-fuerte',
                tamano: 'Pequeño',
            },
            {
                nombre: 'Con bajas',
                cantidad: this.totalDadosDeBaja,
                color: 'text-rojo-fuerte',
                tamano: 'Pequeño',
            },
        ];
    }

    get totalAdministradores(): number {
        return this.usuarios.filter((u) => u.rol === 'admin').length;
    }

    get totalActivos(): number {
        return this.usuarios.filter((u) => u.fecha_baja === null).length;
    }

    get totalDadosDeBaja(): number {
        return this.usuarios.filter((u) => u.fecha_baja !== null).length;
    }

    get totalPrimeraCategoria(): number {
        const primera = this.categorias[0]?.nombre;
        return primera ? this.usuarios.filter((u) => u.categoria.nombre === primera).length : 0;
    }

    get totalSegundaCategoria(): number {
        const segunda = this.categorias[1]?.nombre;
        return segunda ? this.usuarios.filter((u) => u.categoria.nombre === segunda).length : 0;
    }

    get informacionEstadoTabla(): string {
        if (this.cargando) {
            return 'Cargando censo de miembros...';
        }
        return `${this.meta.total} miembros registrados · Página ${this.meta.current_page} de ${Math.max(1, this.meta.last_page)}`;
    }

    exportarPDF(): void {
        // Pendiente de implementación en fase de exportación.
    }

    private aplicarFiltroLocal(): void {
        if (this.filtroActivo === 'Todas' || this.filtroActivo === 'Con bajas') {
            this.participantesFiltrados = [...this.participantes];
        } else if (this.filtroActivo === 'Administradores') {
            this.participantesFiltrados = this.participantes.filter(
                (p) => p.rolInterno === 'Administrador/a'
            );
        } else {
            this.participantesFiltrados = this.participantes.filter(
                (p) => p.categoria === this.filtroActivo
            );
        }
    }

    private mapearAParticipante(usuario: Usuario): ParticipanteCensado {
        return {
            id: String(usuario.id),
            nombre: usuario.nombre,
            apellidos: usuario.apellidos,
            categoria: usuario.categoria.nombre,
            email: usuario.email,
            telefono: '',
            fechaAlta: new Date(usuario.anio_ingreso, 0, 1),
            cuadrilla: 'Basatiak',
            rolInterno: usuario.rol === 'admin' ? 'Administrador/a' : 'Usuario/a',
            estadoCuenta: usuario.fecha_baja ? 'Dado de baja' : 'Cuenta activa',
            cuota: 'Al corriente',
            tareas: 0,
            numHorasCompromiso: 0,
        };
    }
}
