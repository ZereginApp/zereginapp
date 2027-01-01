<?php

namespace App\Http\Requests;

/**
 * Valida los datos de POST /api/admin/usuarios/{usuario}/reactivar (reactivarUsuario): solo el
 * motivo.
 */
class ReactivarUsuarioRequest extends ConMotivoRequest {}
