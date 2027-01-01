<?php

namespace App\Models;

use App\Enums\EstadoInscripcion;
use App\Enums\EstadoTarea;
use App\Models\Concerns\ConvencionesApi;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class Tarea extends Model
{
    use ConvencionesApi, HasFactory, SoftDeletes;

    protected $table = 'tareas';

    protected $fillable = ['tipo_tarea_id', 'creador_id', 'responsable_id', 'titulo', 'descripcion', 'inicio', 'fin', 'punto_encuentro', 'instrucciones', 'plazas_minimas', 'plazas_maximas', 'estado', 'antiguedad_minima', 'limite_inscripcion', 'limite_cancelacion', 'admite_lista_espera'];

    protected function casts(): array
    {
        return ['estado' => EstadoTarea::class, 'inicio' => 'datetime', 'fin' => 'datetime', 'limite_inscripcion' => 'datetime', 'limite_cancelacion' => 'datetime', 'admite_lista_espera' => 'boolean', 'plazas_minimas' => 'integer', 'plazas_maximas' => 'integer', 'antiguedad_minima' => 'integer'];
    }

    public function tipoTarea(): BelongsTo
    {
        return $this->belongsTo(TipoTarea::class);
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'creador_id');
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'responsable_id');
    }

    public function inscripciones(): HasMany
    {
        return $this->hasMany(Inscripcion::class);
    }

    /**
     * La inscripción de un único usuario. Se carga siempre con conInscripcionDe() o
     * cargarInscripcionDe(), que indican de quién: sin ese filtro, sería la de cualquier inscrito.
     */
    public function inscripcionPropia(): HasOne
    {
        return $this->hasOne(Inscripcion::class);
    }

    public function categoriasPermitidas(): BelongsToMany
    {
        return $this->belongsToMany(Categoria::class, 'categoria_tarea');
    }

    public function historialOrigen(): HasMany
    {
        return $this->hasMany(HistorialAccion::class, 'tarea_id');
    }

    public function historialDestino(): HasMany
    {
        return $this->hasMany(HistorialAccion::class, 'tarea_destino_id');
    }

    /**
     * Una fecha recibida, tal como quedará en la base de datos: hora de Madrid, sin milisegundos
     * ni desfase. Sirve para comprobar antes de guardar lo mismo que comprobarán las restricciones
     * CHECK. Los textos devueltos (Y-m-d H:i:s) se pueden comparar directamente.
     */
    public static function fechaComoSeGuarda(DateTimeInterface|string $fecha): string
    {
        return (new static)->fromDateTime($fecha);
    }

    /**
     * Las relaciones que usan los resources de tarea, las mismas en los listados y en el detalle.
     * Se pasan a with() o a load().
     *
     * @return array<int|string, mixed>
     */
    public static function relacionesDeResumen(): array
    {
        return [
            'tipoTarea',
            /* El mismo orden que GET /api/categorias. Los nombres son únicos: no hace falta
            desempatar. */
            'categoriasPermitidas' => fn ($categorias) => $categorias->orderBy('nombre'),
        ];
    }

    /**
     * Las tareas que un usuario ve fuera de la administración: las publicadas y las
     * canceladas en las que tiene inscripción, aunque la cancelara él antes. Nunca los borradores,
     * tampoco si el usuario es administrador. SoftDeletes deja fuera las eliminadas.
     */
    #[Scope]
    protected function visiblesPara(Builder $consulta, Usuario $usuario): void
    {
        /* Agrupado, para que el orWhere no anule los demás filtros de la consulta. */
        $consulta->where(fn (Builder $visibles) => $visibles
            ->where('estado', EstadoTarea::Publicada)
            ->orWhere(fn (Builder $canceladas) => $canceladas
                ->where('estado', EstadoTarea::Cancelada)
                ->whereHas('inscripciones', fn (Builder $inscripciones) => $inscripciones->whereBelongsTo($usuario))));
    }

    /**
     * Las publicadas con plazas libres. Una cancelada también las tiene, porque cancelarla libera
     * todas, pero nadie puede ocuparlas. No mira el plazo de inscripción, que es una regla.
     */
    #[Scope]
    protected function publicadasConPlazas(Builder $consulta): void
    {
        $consulta->where('estado', EstadoTarea::Publicada)->whereHas(
            'inscripciones',
            fn (Builder $inscripciones) => $inscripciones->where('estado', EstadoInscripcion::Confirmada),
            '<',
            DB::raw('tareas.plazas_maximas'),
        );
    }

    /**
     * Carga en inscripcionPropia la inscripción del usuario indicado, en cualquier estado y con su
     * posición en la lista de espera: una consulta para todas las tareas.
     */
    #[Scope]
    protected function conInscripcionDe(Builder $consulta, Usuario $usuario): void
    {
        $consulta->with(self::inscripcionDe($usuario));
    }

    /** Lo mismo que conInscripcionDe() para una tarea ya cargada. */
    public function cargarInscripcionDe(Usuario $usuario): static
    {
        return $this->load(self::inscripcionDe($usuario));
    }

    /**
     * Las dos formas de cargar la inscripción propia filtran por el mismo usuario.
     *
     * @return array<string, \Closure>
     */
    private static function inscripcionDe(Usuario $usuario): array
    {
        return ['inscripcionPropia' => fn ($inscripcion) => $inscripcion
            ->whereBelongsTo($usuario)
            ->conPosicionEspera()];
    }

    /**
     * Carga todo lo que TareaDetalleResource necesita de la tarea para un usuario, en un número fijo
     * de consultas: no depende de cuántas inscripciones o categorías tenga.
     */
    public function cargarDetallePara(Usuario $usuario): static
    {
        return $this->load(self::relacionesDeResumen())->cargarOcupacion()->cargarInscripcionDe($usuario);
    }

    /**
     * Las tareas que empiezan un día del calendario ($dia, como Y-m-d), en hora de Madrid, que es
     * como se guardan las fechas. Una que cruza la medianoche solo cuenta el día en que empieza.
     */
    #[Scope]
    protected function queEmpiezanEl(Builder $consulta, string $dia): void
    {
        /* Un rango usa el índice de inicio; whereDate(), no. El "!" pone la hora a 00:00, y addDay()
        suma un día del calendario, no 24 horas: también vale para los cambios de hora. */
        $desde = Carbon::createFromFormat('!Y-m-d', $dia, config('app.timezone'));

        $consulta->where('inicio', '>=', $desde)->where('inicio', '<', $desde->copy()->addDay());
    }

    /**
     * Plazas libres según la ocupación, que debe estar cargada (cargarOcupacion() o
     * conOcupacion()). Las reglas nunca dejan más confirmados que plazas; max() es una
     * salvaguarda, porque el contrato promete que nunca es negativo.
     */
    public function plazasDisponibles(): int
    {
        return max(0, $this->plazas_maximas - $this->plazas_ocupadas);
    }

    /**
     * Confirmados que faltan para llegar al mínimo, según la ocupación, que debe estar cargada. La
     * lista de espera no cuenta.
     */
    public function plazasFaltantes(): int
    {
        return max(0, $this->plazas_minimas - $this->plazas_ocupadas);
    }

    /** Si llega al mínimo de confirmados. Con un mínimo de 0, siempre. */
    public function estaCubierta(): bool
    {
        return $this->plazasFaltantes() === 0;
    }

    /**
     * Si hay alguna plaza libre. Las cuenta siempre en la base de datos, a diferencia de
     * plazasDisponibles(): un recuento cargado antes de bloquear la fila podría estar desfasado.
     */
    public function quedanPlazas(): bool
    {
        return $this->inscripciones()->where('estado', EstadoInscripcion::Confirmada)->count() < $this->plazas_maximas;
    }

    /**
     * Añade la ocupación (plazas_ocupadas y en_espera) a una tarea ya cargada, con una consulta
     * de recuento y sin cargar las inscripciones.
     */
    public function cargarOcupacion(): static
    {
        return $this->loadCount(self::recuentosDeOcupacion());
    }

    /**
     * Lo mismo que cargarOcupacion() para todas las tareas de una consulta (listados): una
     * subconsulta de recuento por columna, no una consulta por tarea.
     */
    #[Scope]
    protected function conOcupacion(Builder $consulta): void
    {
        $consulta->withCount(self::recuentosDeOcupacion());
    }

    /**
     * Las dos formas de cargar la ocupación cuentan lo mismo.
     *
     * @return array<string, \Closure>
     */
    private static function recuentosDeOcupacion(): array
    {
        return [
            'inscripciones as plazas_ocupadas' => fn (Builder $inscripciones) => $inscripciones->where('estado', EstadoInscripcion::Confirmada),
            'inscripciones as en_espera' => fn (Builder $inscripciones) => $inscripciones->where('estado', EstadoInscripcion::EnEspera),
        ];
    }
}
