<?php

namespace App\Models;

use App\Enums\EstadoInscripcion;
use App\Models\Concerns\ConvencionesApi;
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
