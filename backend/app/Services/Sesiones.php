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
 *
 * Las sesiones se cierran borrando sus filas: la siguiente petición con esa cookie llega sin
 * sesión y recibe 401. La tabla está en la conexión por defecto, así que el borrado se deshace
 * si falla la transacción en la que se hace.
 */
class Sesiones
{
    /**
     * Cierra las sesiones del usuario en otros dispositivos y conserva la actual. La usa el
     * cambio de contraseña. Conviene regenerar antes el id de la sesión actual y pasar el nuevo:
     * así también se borra la fila con el id antiguo.
     *
     * @param  string  $excepto  Id de la sesión que se conserva.
     */
    public function cerrarOtras(Usuario $usuario, string $excepto): void
    {
        $this->cerrar($usuario, $excepto);
    }

    /**
     * Cierra todas las sesiones del usuario. La usa la baja, para que una cookie antigua no
     * vuelva a servir si el miembro se reactiva, y la usarán la contraseña provisional y la
     * recuperación por email.
     */
    public function cerrarTodas(Usuario $usuario): void
    {
        $this->cerrar($usuario, null);
    }

    private function cerrar(Usuario $usuario, ?string $excepto): void
    {
        /* Se invalida también el remember_token para que una cookie persistente antigua
        no vuelva a abrir sesión (por ejemplo, en otros dispositivos o si el miembro se reactiva). */
        $usuario->forceFill(['remember_token' => null])->save();

        if (config('session.driver') !== 'database') {
            Log::warning('No se han cerrado las sesiones del usuario: el driver de sesión no es "database".', [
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
