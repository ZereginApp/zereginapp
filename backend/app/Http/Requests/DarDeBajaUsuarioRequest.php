<?php

namespace App\Http\Requests;

/**
 * Valida los datos de POST /api/admin/usuarios/{usuario}/baja (darDeBajaUsuario): solo el motivo.
 */
class DarDeBajaUsuarioRequest extends ConMotivoRequest {}
