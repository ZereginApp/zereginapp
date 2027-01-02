import { ChangeDetectorRef, Component, EventEmitter, OnInit, Output } from '@angular/core';
import { HttpErrorResponse } from '@angular/common/http';
import { Categoria, Rol } from '../../../../../models/usuario-actual.model';
import { Usuario } from '../../../../../models/usuario-admin.model';
import { UsuariosService } from '../../../../../services/usuarios/usuarios.service';
import { CatalogosService } from '../../../../../services/catalogos/catalogos.service';

@Component({
  selector: 'app-invitar-participante-modal',
  standalone: false,
  templateUrl: './invitar-participante-modal.component.html',
  styleUrl: './invitar-participante-modal.component.css',
})

export class InvitarParticipanteModal implements OnInit {

    @Output() cerrarInvitacion = new EventEmitter<void>();
    @Output() usuarioCreado = new EventEmitter<Usuario>();

    categorias: Categoria[] = [];
    anioActual: number = new Date().getFullYear();

    nombre: string = '';
    apellidos: string = '';
    email: string = '';
    categoriaId: number | null = null;
    rol: Rol = 'miembro';
    anioIngreso: number = this.anioActual;
    contrasenaProvisional: string = '';
    mostrarContrasena: boolean = false;

    guardando: boolean = false;
    mostrarResultado: boolean = false;
    mensajeError: string = '';
    erroresCampos: Record<string, string[]> = {};
    miembroCreado: Usuario | null = null;

    constructor(
        private usuariosService: UsuariosService,
        private catalogosService: CatalogosService,
        private cdr: ChangeDetectorRef
    ) {}

    ngOnInit(): void {
        this.catalogosService.listarCategorias().subscribe({
            next: (categorias) => {
                this.categorias = categorias;
                if (this.categoriaId === null && categorias.length > 0) {
                    this.categoriaId = categorias[0].id;
                }
                this.cdr.markForCheck();
            },
            error: () => {
                this.mensajeError = 'No se han podido cargar las categorías.';
                this.cdr.markForCheck();
            },
        });
    }

    get formularioValido(): boolean {
        return Boolean(
            this.nombre.trim() &&
            this.apellidos.trim() &&
            this.email.trim() &&
            this.categoriaId !== null &&
            this.anioIngreso >= 1901 &&
            this.anioIngreso <= this.anioActual &&
            this.contrasenaProvisional.length >= 8
        );
    }

    limpiarErrores(): void {
        this.mensajeError = '';
        this.erroresCampos = {};
    }

    alternarContrasena(): void {
        this.mostrarContrasena = !this.mostrarContrasena;
    }

    private obtenerPrimerError(errores: Record<string, string[]>): string {
        const primerCampo = Object.keys(errores)[0];
        return primerCampo && errores[primerCampo]?.length ? errores[primerCampo][0] : '';
    }

    generarInvitacion(event: Event): void {
        event.preventDefault();

        if (this.guardando || !this.formularioValido || this.categoriaId === null) {
            return;
        }

        this.limpiarErrores();
        this.mostrarResultado = false;
        this.guardando = true;

        this.usuariosService
            .crear({
                nombre: this.nombre.trim(),
                apellidos: this.apellidos.trim(),
                email: this.email.trim(),
                rol: this.rol,
                categoria_id: Number(this.categoriaId),
                anio_ingreso: Number(this.anioIngreso),
                contrasena_provisional: this.contrasenaProvisional,
            })
            .subscribe({
                next: (usuario) => {
                    this.guardando = false;
                    this.miembroCreado = usuario;
                    this.mostrarResultado = true;
                    this.usuarioCreado.emit(usuario);

                    this.nombre = '';
                    this.apellidos = '';
                    this.email = '';
                    this.contrasenaProvisional = '';
                    this.anioIngreso = this.anioActual;
                    this.cdr.markForCheck();
                },
                error: (err: HttpErrorResponse) => {
                    this.guardando = false;

                    if (err.status === 422) {
                        this.erroresCampos = err.error?.errors ?? {};
                        this.mensajeError =
                            this.obtenerPrimerError(this.erroresCampos) ||
                            err.error?.message ||
                            'Revisa los datos introducidos.';
                    } else {
                        this.mensajeError = 'No se ha podido dar de alta al participante. Inténtalo de nuevo.';
                    }
                    this.cdr.markForCheck();
                },
            });
    }
}
