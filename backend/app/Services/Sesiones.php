<?php

namespace App\Services;

use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Operaciones sobre las sesiones abiertas de un usuario.
 *
 * Depende del driver de sesión "database" (SESSION_DRIVER), el de local y producción: solo
 * así las sesiones están en una tabla con el user_id de su usuario. Con otro driver (array en
 * las pruebas, file...) no hay forma de encontrarlas, así que no se cierra ninguna y queda un
 * aviso en el log.
 */
class Sesiones
{
    /**
     * Cierra las sesiones del usuario en otros dispositivos borrando sus filas de la tabla de
     * sesiones. Su siguiente petición llega sin sesión y recibe 401.
     *
     * La usan el cambio de contraseña, que conserva la sesión actual ($excepto), y la usarán
     * la contraseña provisional y la recuperación por email, que las cierran todas.
     * Si se conserva la sesión actual, conviene regenerar antes su id y pasar el nuevo: así
     * también se borra la fila con el id antiguo.
     *
     * @param  string|null  $excepto  Id de la sesión que se conserva; null para cerrarlas todas.
     */
    public function cerrarOtras(Usuario $usuario, ?string $excepto = null): void
    {
        if (config('session.driver') !== 'database') {
            Log::warning('No se han cerrado las otras sesiones del usuario: el driver de sesión no es "database".', [
                'usuario_id' => $usuario->id,
                'driver' => config('session.driver'),
            ]);

            return;
        }

        DB::connection(config('session.connection'))
            ->table(config('session.table'))
            ->where('user_id', $usuario->id)
            ->when($excepto !== null, fn ($consulta) => $consulta->where('id', '!=', $excepto))
            ->delete();
    }
}
