<?php

namespace App\Http\Requests;

/**
 * Valida los datos de POST /api/admin/tareas/{tarea}/participantes/{usuario}/baja
 * (darDeBajaParticipante): solo el motivo.
 */
class DarDeBajaParticipanteRequest extends ConMotivoRequest {}
