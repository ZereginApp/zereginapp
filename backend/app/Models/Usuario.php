<?php

namespace App\Models;

use App\Models\Concerns\ConvencionesApi;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class Usuario extends Authenticatable
{
    use ConvencionesApi, HasFactory, Notifiable;

    protected $table = 'usuarios';

    protected $fillable = ['categoria_id', 'nombre', 'apellidos', 'email', 'password', 'rol', 'anio_ingreso', 'fecha_baja'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'anio_ingreso' => 'integer', 'fecha_baja' => 'datetime'];
    }

    /**
     * El email se guarda siempre en minúsculas. SQLite distingue mayúsculas y MySQL no: sin esto,
     * la unicidad y el inicio de sesión se comportarían distinto en las pruebas y en producción.
     * Los FormRequest que reciben un email lo pasan también a minúsculas antes de validarlo.
     */
    protected function email(): Attribute
    {
        return Attribute::make(set: fn (string $email) => Str::lower($email));
    }

    /** Activo si no tiene fecha de baja. */
    public function estaActivo(): bool
    {
        return $this->fecha_baja === null;
    }

    public function esAdmin(): bool
    {
        return $this->rol === 'admin';
    }

    /**
     * Años desde el ingreso en el año indicado, por defecto, el actual. Para los requisitos
     * de una tarea se indica el año en que empieza: en diciembre ya se puede publicar una de agosto.
     */
    public function antiguedad(?int $anio = null): int
    {
        return max(0, ($anio ?? now()->year) - $this->anio_ingreso);
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function inscripciones(): HasMany
    {
        return $this->hasMany(Inscripcion::class);
    }

    public function tareasCreadas(): HasMany
    {
        return $this->hasMany(Tarea::class, 'creador_id');
    }

    public function tareasResponsable(): HasMany
    {
        return $this->hasMany(Tarea::class, 'responsable_id');
    }

    public function tareasInscritas(): BelongsToMany
    {
        return $this->belongsToMany(Tarea::class, 'inscripciones')->withPivot(['id', 'estado', 'origen', 'creada_por_id', 'en_espera_desde', 'cancelada_at'])->withTimestamps();
    }

    public function inscripcionesCreadasComoAdmin(): HasMany
    {
        return $this->hasMany(Inscripcion::class, 'creada_por_id');
    }

    public function accionesComoAdmin(): HasMany
    {
        return $this->hasMany(HistorialAccion::class, 'admin_id');
    }

    public function accionesQueLeAfectan(): BelongsToMany
    {
        return $this->belongsToMany(HistorialAccion::class, 'historial_accion_usuario', 'usuario_id', 'historial_accion_id');
    }
}
