<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class HistorialAccion extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'historial_acciones';

    protected $fillable = ['admin_id', 'tarea_id', 'tarea_destino_id', 'tipo_accion', 'motivo', 'created_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function administrador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'admin_id');
    }

    public function usuariosAfectados(): BelongsToMany
    {
        return $this->belongsToMany(Usuario::class, 'historial_accion_usuario', 'historial_accion_id', 'usuario_id');
    }

    public function tareaOrigen(): BelongsTo
    {
        return $this->belongsTo(Tarea::class, 'tarea_id')->withTrashed();
    }

    public function tareaDestino(): BelongsTo
    {
        return $this->belongsTo(Tarea::class, 'tarea_destino_id')->withTrashed();
    }
}
