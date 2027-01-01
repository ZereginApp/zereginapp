<?php

namespace App\Models;

use App\Enums\EstadoInscripcion;
use App\Enums\EstadoTarea;
use App\Models\Concerns\ConvencionesApi;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inscripcion extends Model
{
    use ConvencionesApi, HasFactory;

    protected $table = 'inscripciones';

    protected $fillable = ['tarea_id', 'usuario_id', 'estado', 'origen', 'creada_por_id', 'en_espera_desde', 'cancelada_at'];

    protected function casts(): array
    {
        return ['estado' => EstadoInscripcion::class, 'en_espera_desde' => 'datetime', 'cancelada_at' => 'datetime'];
    }

    /**
     * Cancela la inscripción. Se hace siempre con este método, porque las restricciones CHECK de
     * MySQL exigen cambiar las tres columnas a la vez: una cancelada tiene cancelada_at, y solo
     * una en espera tiene en_espera_desde. SQLite no comprueba esas restricciones, así que las
     * pruebas no lo detectarían.
     */
    public function cancelar(): void
    {
        $this->update(['estado' => EstadoInscripcion::Cancelada, 'cancelada_at' => now(), 'en_espera_desde' => null]);
    }

    /**
     * Pasa de la lista de espera a confirmada. Como en cancelar(), hay que cambiar las dos columnas a
     * la vez.
     */
    public function confirmar(): void
    {
        $this->update(['estado' => EstadoInscripcion::Confirmada, 'en_espera_desde' => null]);
    }

    /**
     * Las confirmadas en otra tarea cuyo horario se cruza con el de la indicada. Es la regla del
     * solapamiento, que usan la inscripción y la promoción de la lista de espera; se combina
     * con el filtro del miembro.
     */
    #[Scope]
    protected function solapadasCon(Builder $consulta, Tarea $tarea): void
    {
        /* Con comparaciones estrictas, dos tareas seguidas no se solapan: una puede acabar a las 12:00
        y la otra empezar a las 12:00. La relación deja fuera las eliminadas (SoftDeletes). */
        $consulta
            ->where('estado', EstadoInscripcion::Confirmada)
            ->where('tarea_id', '!=', $tarea->getKey())
            ->whereHas('tarea', fn (Builder $otra) => $otra
                ->where('estado', '!=', EstadoTarea::Cancelada)
                ->where('inicio', '<', $tarea->fin)
                ->where('fin', '>', $tarea->inicio));
    }

    /**
     * Añade posicion_espera, la posición en la lista de espera de su tarea (1 = la siguiente): por
     * orden de llegada y, si empatan, por id. Se calcula y no se guarda, así que no hay que
     * actualizar al resto cuando alguien sale de la lista. Da 0 si no está en espera.
     */
    #[Scope]
    protected function conPosicionEspera(Builder $consulta): void
    {
        /* Cuenta quienes van delante en la misma tarea, incluida la propia inscripción. */
        $consulta->addSelect(['posicion_espera' => self::query()
            ->from('inscripciones', 'delante')
            ->selectRaw('count(*)')
            ->whereColumn('delante.tarea_id', 'inscripciones.tarea_id')
            ->where('delante.estado', EstadoInscripcion::EnEspera)
            ->where(fn (Builder $orden) => $orden
                ->whereColumn('delante.en_espera_desde', '<', 'inscripciones.en_espera_desde')
                ->orWhere(fn (Builder $empate) => $empate
                    ->whereColumn('delante.en_espera_desde', 'inscripciones.en_espera_desde')
                    ->whereColumn('delante.id', '<=', 'inscripciones.id'))),
        ]);
    }

    /**
     * Las inscripciones de un usuario con todo lo que necesita InscripcionPropiaResource, en un
     * número fijo de consultas: no depende de cuántas sean.
     */
    #[Scope]
    protected function propiasDe(Builder $consulta, Usuario $usuario): void
    {
        $consulta->whereBelongsTo($usuario)->conPosicionEspera()->with([
            'tarea' => fn ($tarea) => $tarea
                ->with(Tarea::relacionesDeResumen())
                ->conOcupacion()
                ->conInscripcionDe($usuario),
        ]);
    }

    /**
     * Las inscripciones con todo lo que necesita ParticipanteResource, en un número fijo de
     * consultas. No filtra por estado ni por tarea.
     */
    #[Scope]
    protected function comoParticipante(Builder $consulta): void
    {
        $consulta->conPosicionEspera()->with(['usuario.categoria', 'tarea']);
    }

    /**
     * Si su titular puede cancelarla: está confirmada o en espera y no ha vencido el plazo de
     * cancelación. El instante exacto del límite todavía vale, como en el de inscripción.
     */
    public function puedeCancelarse(): bool
    {
        return $this->estado !== EstadoInscripcion::Cancelada
            && now()->lessThanOrEqualTo($this->tarea->limite_cancelacion);
    }

    public function tarea(): BelongsTo
    {
        return $this->belongsTo(Tarea::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    public function creadaPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'creada_por_id');
    }
}
