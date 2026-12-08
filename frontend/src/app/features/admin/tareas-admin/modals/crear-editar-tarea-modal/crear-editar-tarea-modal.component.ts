import { Component, EventEmitter, Input, OnChanges, Output, SimpleChanges } from '@angular/core';
import { Participante, calcularAntiguedad } from '../../../../../models/participante.model';
import { Tarea } from '../../../../../models/tarea.model';

/*---------------------- TIPOS DE INSCRIPCIÓN ---------------------- */

    // Estados posibles de la inscripción de un participante en una tarea.
    type EstadoInscripcion = 'CONFIRMADO' | 'EN ESPERA';

    // Cada inscripción contiene: [idParticipante, idTarea, estado].
    type Inscripcion = [string, string, EstadoInscripcion];

/*------------------------------------------------------------------*/

@Component({
    selector: 'app-crear-editar-tarea-modal',
    standalone: false,
    templateUrl: './crear-editar-tarea-modal.component.html',
    styleUrl: './crear-editar-tarea-modal.component.css',
})
export class CrearEditarTareaModal implements OnChanges {

  /*---------- DATOS DE ENTRADA QUE RECIBE EL COMPONENTE ---------- */

    @Input() tarea: Tarea | null = null;

    // Listas necesarias para las comprobaciones durante la edición.
    @Input() tareas: Tarea[] = [];
    @Input() participantes: Participante[] = [];
    @Input() inscripciones: Inscripcion[] = [];

  /*----------------------------------------------------------------*/ 


  /*------------------ LÓGICA DEL BOTÓN DE CERRAR ----------------- */
    @Output() cerrarCrearEditarTareaModal = new EventEmitter<void>();
  /*----------------------------------------------------------------*/ 


  /*-------------- OBTENER EL MODO DE FUNCIONAMIENTO -------------- */

    get modoCrear(): boolean {
        return this.tarea === null;
    }

    get modoEditar(): boolean {
        return this.tarea !== null;
    }

  /*----------------------------------------------------------------*/ 


  /*------------------ RESULTADO DE LA OPERACIÓN ------------------ */

    tipoResultado: 'BORRADOR' | 'PUBLICADA' | 'EDITADA' | null = null;

  /*----------------------------------------------------------------*/ 


  /*--------------------- DATOS DEL FORMULARIO -------------------- */

    nombre = '';
    descripcionCorta = '';
    descripcionLarga = '';
    categoria = '';
    imagenSeleccionada = 0;
    fecha = '';
    horaInicio = '';
    horaFin = '';
    ubicacion = '';
    instrucciones = '';
    plazasMinimas = 1;
    plazasMaximas = 1;
    antiguedadMinima = 0;

    requisitoCategoria: 'Blusa' | 'Neska' | 'Blusa/Neska' = 'Blusa/Neska';

    plazoInscripcion = '';
    plazoDesinscripcion = '';
    listaEsperaPosible = false;

    motivoEdicion = '';

    // Indica que el usuario ha leído y acepta los avisos.
    avisosLeidos = false;

  /*----------------------------------------------------------------*/ 


  /*--------------------- OPCIONES DISPONIBLES -------------------- */

    imagenesDisponibles: number[] = [0, 1, 2, 3, 4, 5, 6, 7];

    categorias: string[] = [
        'Servicio de bebidas',
        'Servicio de comida',
        'Compras',
        'Juegos y deportes',
        'Orden y limpieza',
        'Música y espectáculos',
        'Infraestructuras y sonido',
        'Seguridad',
        'Visitas institucionales',
        'Asamblea'
    ];

  /*----------------------------------------------------------------*/ 


  /*---------------- INICIALIZACIÓN DEL FORMULARIO ---------------- */

    ngOnChanges(changes: SimpleChanges): void {

        if (changes['tarea']) {

            this.tipoResultado = null;
            this.motivoEdicion = '';
            this.avisosLeidos = false;

            if (this.tarea) {

                // ---------------------------------------------
                // MODO EDICIÓN: cargar los datos de la tarea.
                // ---------------------------------------------

                this.nombre = this.tarea.nombre;
                this.descripcionCorta = this.tarea.descripcionCorta;
                this.descripcionLarga = this.tarea.descripcionLarga;
                this.categoria = this.tarea.categoria;
                this.imagenSeleccionada = this.tarea.imagen;

                this.fecha = this.obtenerFechaInput(this.tarea.fecha);

                this.horaInicio = this.tarea.horaInicio;
                this.horaFin = this.tarea.horaFin;
                this.ubicacion = this.tarea.ubicacion;
                this.instrucciones = this.tarea.instrucciones;

                this.plazasMinimas = this.tarea.plazasMinimas;
                this.plazasMaximas = this.tarea.plazasMaximas;

                this.antiguedadMinima = this.tarea.antiguedad_min;
                this.requisitoCategoria = this.tarea.requisito_categoria;

                this.plazoInscripcion = this.obtenerFechaInput(this.tarea.plazoInscripcion);
                this.plazoDesinscripcion = this.obtenerFechaInput(this.tarea.plazoDesinscripcion);

                this.listaEsperaPosible = this.tarea.listaEsperaPosible;

            } else {

                // ---------------------------------------------
                // MODO CREACIÓN: inicializar campos vacíos.
                // ---------------------------------------------

                this.nombre = '';
                this.descripcionCorta = '';
                this.descripcionLarga = '';
                this.categoria = '';
                this.imagenSeleccionada = 0;

                this.fecha = '';

                this.horaInicio = '';
                this.horaFin = '';
                this.ubicacion = '';
                this.instrucciones = '';

                this.plazasMinimas = 1;
                this.plazasMaximas = 1;

                this.antiguedadMinima = 0;
                this.requisitoCategoria = 'Blusa/Neska';

                this.plazoInscripcion = '';
                this.plazoDesinscripcion = '';

                this.listaEsperaPosible = false;

            }

        }

    }

  /*----------------------------------------------------------------*/ 


  /*--------------------- SELECCIÓN DE IMAGEN --------------------- */

    seleccionarImagen(imagen: number): void {

        this.imagenSeleccionada = imagen;
        this.reiniciarResultado();

    }

    obtenerRutaImagen(imagen: number): string {

        // Las imágenes del proyecto tienen extensión .JPG.
        return `/events/${imagen}.jpg`;

    }

  /*----------------------------------------------------------------*/ 


  /*--------------------- CONVERSIÓN DE FECHAS --------------------- */

    obtenerFechaInput(fecha: Date | string | null | undefined): string {

        if (!fecha) return '';

        const fechaConvertida = fecha instanceof Date
            ? fecha
            : new Date(fecha);

        if (isNaN(fechaConvertida.getTime())) return '';

        const anyo = fechaConvertida.getFullYear();
        const mes = String(fechaConvertida.getMonth() + 1).padStart(2, '0');
        const dia = String(fechaConvertida.getDate()).padStart(2, '0');

        return `${anyo}-${mes}-${dia}`;

    }


    // Convierte una fecha YYYY-MM-DD en una fecha local.
    private convertirFechaLocal(fecha: string): Date {

        const [anyo, mes, dia] = fecha.split('-').map(Number);

        return new Date(anyo, mes - 1, dia);

    }

  /*----------------------------------------------------------------*/ 


  /*----------------- VALIDACIONES DEL FORMULARIO ----------------- */

    get plazasValidas(): boolean {

        return this.plazasMinimas > 0 &&
            this.plazasMaximas >= this.plazasMinimas;

    }

    get horarioValido(): boolean {

        return !!this.horaInicio &&
            !!this.horaFin &&
            this.horaFin > this.horaInicio;

    }

    get plazosValidos(): boolean {

        return !!this.fecha &&
            !!this.plazoInscripcion &&
            !!this.plazoDesinscripcion &&
            this.plazoInscripcion <= this.plazoDesinscripcion &&
            this.plazoDesinscripcion <= this.fecha;

    }

  /*----------------------------------------------------------------*/ 


  /*-------------- OBTENER INSCRIPCIONES DE LA TAREA -------------- */

    // Recupera todas las inscripciones de la tarea actual.
    get inscripcionesTarea(): Inscripcion[] {

        if (!this.tarea) return [];

        return this.inscripciones.filter(
            inscripcion => inscripcion[1] === this.tarea!.id
        );

    }


    // Recupera las personas inscritas, tanto confirmadas como en espera.
    get participantesInscritos(): Participante[] {

        const idsParticipantes = new Set(
            this.inscripcionesTarea.map(inscripcion => inscripcion[0])
        );

        return this.participantes.filter(
            participante => idsParticipantes.has(participante.id)
        );

    }


    // Número de inscripciones confirmadas de la tarea actual.
    get numeroConfirmados(): number {

        return this.inscripcionesTarea.filter(
            inscripcion => inscripcion[2] === 'CONFIRMADO'
        ).length;

    }

  /*----------------------------------------------------------------*/ 


  /*--------------- COMPROBACIÓN DE PLAZAS MÁXIMAS ---------------- */

    // Bloquea el guardado si se han reducido las plazas máximas
    // por debajo del número de participantes confirmados.
    get bloqueoPlazas(): boolean {

        if (!this.tarea) return false;

        const plazasReducidas =
            this.plazasMaximas < this.tarea.plazasMaximas;

        return plazasReducidas &&
            this.numeroConfirmados > this.plazasMaximas;

    }

  /*----------------------------------------------------------------*/ 


  /*----------------- COMPROBACIÓN DE REQUISITOS ------------------ */

    private cumpleCategoria(
        participante: Participante,
        requisito: 'Blusa' | 'Neska' | 'Blusa/Neska'
    ): boolean {

        if (requisito === 'Blusa/Neska') {
            return participante.categoria === 'Blusa' ||
                participante.categoria === 'Neska';
        }

        return participante.categoria === requisito;

    }


    private cumpleAntiguedad(
        participante: Participante,
        antiguedadMinima: number,
        fechaTarea: Date
    ): boolean {

        return calcularAntiguedad(participante, fechaTarea) >= antiguedadMinima;

    }


    // Devuelve los participantes que antes cumplían los requisitos
    // y que dejarían de cumplirlos con la nueva configuración.
    get participantesQueIncumplenRequisitos(): string[] {

        if (!this.tarea) return [];

        const fechaAnterior = this.convertirFechaLocal(
            this.obtenerFechaInput(this.tarea.fecha)
        );

        const fechaNueva = this.convertirFechaLocal(this.fecha);

        const afectados: string[] = [];

        for (const participante of this.participantesInscritos) {

            const cumpliaAntes =
                this.cumpleCategoria(participante, this.tarea.requisito_categoria) &&
                this.cumpleAntiguedad(
                    participante,
                    this.tarea.antiguedad_min,
                    fechaAnterior
                );

            const cumpleAhora =
                this.cumpleCategoria(participante, this.requisitoCategoria) &&
                this.cumpleAntiguedad(
                    participante,
                    this.antiguedadMinima,
                    fechaNueva
                );

            if (cumpliaAntes && !cumpleAhora) {

                const nombreCompleto =
                    `${participante.nombre} ${participante.apellidos}`;

                afectados.push(nombreCompleto);

            }

        }

        return afectados;

    }

  /*----------------------------------------------------------------*/ 


  /*--------------- COMPROBACIÓN DE SOLAPAMIENTOS ----------------- */

    // Construye el intervalo real de una tarea.
    // Si la hora final es igual o anterior a la inicial,
    // entiende que la tarea termina al día siguiente.
    private obtenerIntervaloTarea(
        fecha: Date,
        horaInicio: string,
        horaFin: string
    ): { inicio: number; fin: number } {

        const inicio = new Date(fecha);
        const fin = new Date(fecha);

        const [horaInicial, minutoInicial] = horaInicio.split(':').map(Number);
        const [horaFinal, minutoFinal] = horaFin.split(':').map(Number);

        inicio.setHours(horaInicial, minutoInicial, 0, 0);
        fin.setHours(horaFinal, minutoFinal, 0, 0);

        if (fin.getTime() <= inicio.getTime()) {
            fin.setDate(fin.getDate() + 1);
        }

        return {
            inicio: inicio.getTime(),
            fin: fin.getTime()
        };

    }


    // Comprueba si dos intervalos horarios se solapan.
    private haySolapamiento(
        intervaloA: { inicio: number; fin: number },
        intervaloB: { inicio: number; fin: number }
    ): boolean {

        return intervaloA.inicio < intervaloB.fin &&
            intervaloA.fin > intervaloB.inicio;

    }


    // Devuelve los conflictos nuevos que provoca el cambio de fecha u horario.
    get conflictosHorario(): string[] {

        if (!this.tarea || !this.fecha || !this.horaInicio || !this.horaFin) {
            return [];
        }

        const fechaAnterior = this.convertirFechaLocal(
            this.obtenerFechaInput(this.tarea.fecha)
        );

        const fechaNueva = this.convertirFechaLocal(this.fecha);

        const intervaloAnterior = this.obtenerIntervaloTarea(
            fechaAnterior,
            this.tarea.horaInicio,
            this.tarea.horaFin
        );

        const intervaloNuevo = this.obtenerIntervaloTarea(
            fechaNueva,
            this.horaInicio,
            this.horaFin
        );

        const conflictos: string[] = [];

        for (const inscripcion of this.inscripcionesTarea) {

            const idParticipante = inscripcion[0];

            const participante = this.participantes.find(
                persona => persona.id === idParticipante
            );

            if (!participante) continue;

            // Buscar las otras tareas en las que está inscrita la persona.
            const otrasInscripciones = this.inscripciones.filter(
                otra =>
                    otra[0] === idParticipante &&
                    otra[1] !== this.tarea!.id
            );

            for (const otraInscripcion of otrasInscripciones) {

                const otraTarea = this.tareas.find(
                    tarea => tarea.id === otraInscripcion[1]
                );

                if (!otraTarea) continue;

                // No considerar tareas canceladas o finalizadas.
                if (
                    otraTarea.estado === 'CANCELADA' ||
                    otraTarea.estado === 'FINALIZADA'
                ) {
                    continue;
                }

                const intervaloOtraTarea = this.obtenerIntervaloTarea(
                    new Date(otraTarea.fecha),
                    otraTarea.horaInicio,
                    otraTarea.horaFin
                );

                const yaExistiaConflicto = this.haySolapamiento(
                    intervaloAnterior,
                    intervaloOtraTarea
                );

                const existeNuevoConflicto = this.haySolapamiento(
                    intervaloNuevo,
                    intervaloOtraTarea
                );

                // Solo avisar cuando el cambio introduce un conflicto nuevo.
                if (!yaExistiaConflicto && existeNuevoConflicto) {

                    const nombreCompleto =
                        `${participante.nombre} ${participante.apellidos}`;

                    const mensaje =
                        `${nombreCompleto}: solapamiento con "${otraTarea.nombre}"`;

                    if (!conflictos.includes(mensaje)) {
                        conflictos.push(mensaje);
                    }

                }

            }

        }

        return conflictos;

    }

  /*----------------------------------------------------------------*/ 


  /*-------------------- AVISOS DE LA EDICIÓN --------------------- */

    // Agrupa los avisos que deben mostrarse antes de guardar.
    get avisosEdicion(): string[] {

        if (!this.tarea) return [];

        const avisos: string[] = [];

        const participantesRequisitos =
            this.participantesQueIncumplenRequisitos;

        if (participantesRequisitos.length > 0) {

            avisos.push(
                `Los siguientes participantes dejarían de cumplir los requisitos: ${participantesRequisitos.join(', ')}.`
            );

        }

        const conflictos = this.conflictosHorario;

        if (conflictos.length > 0) {

            avisos.push(
                `Se producirían nuevos solapamientos horarios: ${conflictos.join('; ')}.`
            );

        }

        return avisos;

    }


    // Indica si el usuario puede guardar la edición.
    get puedeGuardarCambios(): boolean {

        const motivoValido =
            this.motivoEdicion.trim().length >= 5;

        const avisosConfirmados =
            this.avisosEdicion.length === 0 || this.avisosLeidos;

        return motivoValido &&
            avisosConfirmados &&
            !this.bloqueoPlazas &&
            this.tipoResultado !== 'EDITADA';

    }

  /*----------------------------------------------------------------*/ 


  /*---------------- VALIDAR CAMPOS DEL FORMULARIO ---------------- */

    validarCampos(
        formulario: HTMLFormElement,
        campos: string[]
    ): boolean {

        for (const nombreCampo of campos) {

            const campo = formulario.querySelector(
                `[name="${nombreCampo}"]`
            ) as HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement | null;

            if (!campo || !campo.checkValidity()) {

                campo?.reportValidity();

                return false;

            }

        }

        return true;

    }

  /*----------------------------------------------------------------*/ 


  /*----------- REINICIAR RESULTADO AL MODIFICAR DATOS ------------ */

    reiniciarResultado(event?: Event): void {

        this.tipoResultado = null;

        const elemento = event?.target as HTMLInputElement | HTMLTextAreaElement | null;

        // Al cambiar el motivo o marcar la confirmación no se pierde
        // la lectura de los avisos.
        if (
            elemento?.name !== 'motivoEdicion' &&
            elemento?.name !== 'avisosLeidos'
        ) {
            this.avisosLeidos = false;
        }

    }

  /*----------------------------------------------------------------*/ 


  /*------------------ GUARDAR COMO BORRADOR ---------------------- */

    guardarBorrador(formulario: HTMLFormElement): void {

        const camposObligatorios = [
            'nombre',
            'fecha',
            'horaInicio',
            'horaFin'
        ];

        if (!this.validarCampos(formulario, camposObligatorios)) {
            return;
        }

        if (!this.horarioValido) {
            return;
        }

        this.tipoResultado = 'BORRADOR';

    }

  /*----------------------------------------------------------------*/ 


  /*---------------------- PUBLICAR TAREA ------------------------- */

    publicarTarea(formulario: HTMLFormElement): void {

        if (!formulario.checkValidity()) {

            formulario.reportValidity();

            return;

        }

        this.tipoResultado = 'PUBLICADA';

    }

  /*----------------------------------------------------------------*/ 

  
  /*--------------- GUARDAR CAMBIOS DE UNA TAREA ------------------ */

    guardarCambios(formulario: HTMLFormElement): void {

        if (!this.puedeGuardarCambios) {
            return;
        }

        if (!formulario.checkValidity()) {

            formulario.reportValidity();

            return;

        }

        if (!this.plazasValidas || !this.horarioValido || !this.plazosValidos) {
            return;
        }

        // Simulación: no se modifica ni se guarda la tarea original.
        this.tipoResultado = 'EDITADA';

    }

  /*----------------------------------------------------------------*/ 


  /*----------------------- CERRAR MODAL -------------------------- */

    cerrarCrearEditarTarea(): void {

        this.cerrarCrearEditarTareaModal.emit();

    }

  /*----------------------------------------------------------------*/ 

}