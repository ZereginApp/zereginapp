<?php

namespace App\Http\Requests;

/**
 * Valida los datos de POST /api/admin/tareas/{tarea}/cancelar (cancelarTarea): solo el motivo.
 */
class CancelarTareaRequest extends ConMotivoRequest {}
