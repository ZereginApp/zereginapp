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
use Illuminate\Database\Eloquent\SoftDeletes;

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
