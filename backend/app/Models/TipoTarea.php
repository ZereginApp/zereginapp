<?php

namespace App\Models;

use App\Models\Concerns\ConvencionesApi;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoTarea extends Model
{
    use ConvencionesApi, HasFactory;

    public $timestamps = false;

    protected $table = 'tipos_tarea';

    protected $fillable = ['nombre'];

    public function tareas(): HasMany
    {
        return $this->hasMany(Tarea::class);
    }
}
