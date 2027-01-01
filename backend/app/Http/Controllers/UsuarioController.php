<?php

namespace App\Http\Controllers;

use App\Enums\CodigoOperacion;
use App\Enums\EstadoInscripcion;
use App\Enums\TipoAccion;
use App\Exceptions\OperacionNoPermitida;
use App\Http\Requests\AsignarContrasenaProvisionalRequest;
use App\Http\Requests\CrearUsuarioRequest;
use App\Http\Requests\DarDeBajaUsuarioRequest;
use App\Http\Requests\ListarUsuariosRequest;
use App\Http\Requests\ModificarUsuarioRequest;
use App\Http\Requests\ReactivarUsuarioRequest;
use App\Http\Resources\UsuarioResource;
use App\Models\Tarea;
use App\Models\Usuario;
use App\Services\Historial;
use App\Services\Inscripciones;
use App\Services\Sesiones;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * Gestión de los miembros por parte del administrador. Todas las rutas van en el grupo admin.
 */
class UsuarioController extends Controller
{
    /**
     * GET /api/admin/usuarios (listarUsuarios). Paginado, por apellidos y nombre.
     */
    public function listar(ListarUsuariosRequest $request): AnonymousResourceCollection
    {
        $buscar = $request->validated('buscar');

        $usuarios = Usuario::query()
            /* Una sola consulta para las categorías de toda la página, en vez de una por miembro. */
            ->with('categoria')
            ->when(! $request->boolean('incluir_bajas'), fn (Builder $consulta) => $consulta->whereNull('fecha_baja'))
            ->when($buscar !== null, function (Builder $consulta) use ($buscar) {
                /* Cada palabra debe aparecer en alguna columna: «marta gom» encuentra a Marta Gómez,
                aunque ninguna columna contenga el texto entero. Cada grupo de orWhere va en su
                propio where(), para que no anule el filtro de las bajas ni el de las demás palabras.
                */
                foreach (preg_split('/\s+/', $buscar, flags: PREG_SPLIT_NO_EMPTY) as $palabra) {
                    $consulta->where(fn (Builder $columnas) => $columnas
                        ->whereLike('nombre', "%{$palabra}%")
                        ->orWhereLike('apellidos', "%{$palabra}%")
                        ->orWhereLike('email', "%{$palabra}%"));
                }
            })
            /* El id desempata a quienes se llaman igual: sin él, podrían cambiar de página entre
            una petición y otra. */
            ->orderBy('apellidos')
            ->orderBy('nombre')
            ->orderBy('id')
            ->paginate()
            /* Sin esto, links.next sería ?page=2 sin la búsqueda: la página 2 de todos los activos. */
            ->withQueryString();

        return UsuarioResource::collection($usuarios);
    }

    /**
     * POST /api/admin/usuarios (crearUsuario). Responde 201: JsonResource lo pone solo cuando el
     * modelo se acaba de crear.
     */
    public function crear(CrearUsuarioRequest $request): UsuarioResource
    {
        /* El contrato usa "contrasena_provisional"; la columna es "password", y el cast "hashed"
        del modelo la guarda cifrada. $hidden la deja fuera de cualquier conversión a JSON. */
        $usuario = Usuario::create([
            ...$request->safe()->except('contrasena_provisional'),
            'password' => $request->validated('contrasena_provisional'),
        ]);

        return new UsuarioResource($usuario->load('categoria'));
    }

    /**
     * GET /api/admin/usuarios/{usuario} (obtenerUsuario). Route model binding no filtra por
     * fecha_baja, así que también devuelve a los miembros de baja; un id que no existe da 404.
     */
    public function mostrar(Usuario $usuario): UsuarioResource
    {
        return new UsuarioResource($usuario->load('categoria'));
    }

    /**
     * PATCH /api/admin/usuarios/{usuario} (modificarUsuario). También a un miembro de baja.
     * Las inscripciones que ya tenía no cambian, aunque deje de cumplir sus requisitos.
     */
    public function modificar(ModificarUsuarioRequest $request, Usuario $usuario): UsuarioResource
    {
        /* Se comprueba después de validar, así que los errores de datos se devuelven antes. Al
        rechazar la petición entera, tampoco se guarda ningún otro campo. Quien quita el rol a otro
        administrador siempre conserva el suyo. */
        if ($usuario->is($request->user()) && $request->validated('rol') === 'miembro') {
            throw new OperacionNoPermitida(
                CodigoOperacion::AccionSobreUnoMismo,
                'No puedes quitarte tu propio rol de administrador.',
            );
        }

        $usuario->update($request->validated());

        /* load() vuelve a leer la categoría, por si ha cambiado categoria_id. */
        return new UsuarioResource($usuario->load('categoria'));
    }

    /**
     * POST /api/admin/usuarios/{usuario}/baja (darDeBajaUsuario). No borra el usuario: rellena
     * fecha_baja, cancela sus inscripciones en tareas que aún no han empezado, promociona a la lista
     * de espera en las plazas que libera, cierra sus sesiones y lo registra en el historial, todo en
     * una transacción.
     */
    public function darDeBaja(DarDeBajaUsuarioRequest $request, Usuario $usuario, Historial $historial, Sesiones $sesiones, Inscripciones $inscripciones): UsuarioResource
    {
        /** @var Usuario $administrador */
        $administrador = $request->user();
        $motivo = $request->validated('motivo');

        /* El middleware activo garantiza que quien hace la petición está activo, así que este caso
        nunca coincide con el de un miembro ya de baja. */
        if ($usuario->is($administrador)) {
            throw new OperacionNoPermitida(
                CodigoOperacion::AccionSobreUnoMismo,
                'No puedes dar de baja tu propia cuenta.',
            );
        }

        $miembro = DB::transaction(function () use ($usuario, $administrador, $motivo, $historial, $sesiones, $inscripciones) {
            /* Se bloquea la fila y se vuelve a leer: si llegan dos bajas a la vez, la segunda espera
            a la primera, ve la fecha_baja y responde usuario_ya_de_baja, en vez de dejar dos
            entradas en el historial. SQLite no bloquea filas, pero tampoco atiende peticiones
            simultáneas. */
            $miembro = Usuario::query()->lockForUpdate()->findOrFail($usuario->getKey());

            if (! $miembro->estaActivo()) {
                throw new OperacionNoPermitida(CodigoOperacion::UsuarioYaDeBaja, 'El miembro ya está dado de baja.');
            }

            $miembro->update(['fecha_baja' => now()]);

            /* Solo las tareas que aún no han empezado: las empezadas y las pasadas conservan su
            historia. whereHas() deja fuera las tareas eliminadas. Una tarea cancelada no tiene
            inscripciones activas, porque cancelarla las cancela todas. */
            $tareaIds = $miembro->inscripciones()
                ->whereIn('estado', [EstadoInscripcion::Confirmada, EstadoInscripcion::EnEspera])
                ->whereHas('tarea', fn (Builder $tarea) => $tarea->where('inicio', '>', now()))
                ->pluck('tarea_id');

            /* Después del miembro y siempre por id, para que dos bajas a la vez no se esperen la una
            a la otra. */
            $tareas = Tarea::query()->whereKey($tareaIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            /* Se leen con las tareas ya bloqueadas: mientras tanto, otro administrador puede haber
            cancelado alguna, y esa inscripción ya no se cancela ni va al historial dos veces. */
            $canceladas = $miembro->inscripciones()
                ->whereIn('tarea_id', $tareas->modelKeys())
                ->whereIn('estado', [EstadoInscripcion::Confirmada, EstadoInscripcion::EnEspera])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($canceladas as $inscripcion) {
                $inscripciones->cancelar($inscripcion, $tareas[$inscripcion->tarea_id]);
            }

            /* Antes del historial: si el historial falla, la transacción también deshace el cierre
            de las sesiones. Cerrarlas impide que una cookie antigua vuelva a servir si el miembro
            se reactiva. */
            $sesiones->cerrarTodas($miembro);

            $historial->registrar($administrador, TipoAccion::BajaMiembro, $motivo, [$miembro]);
            foreach ($canceladas as $inscripcion) {
                $historial->registrar($administrador, TipoAccion::Baja, $motivo, [$miembro], $tareas[$inscripcion->tarea_id]);
            }

            return $miembro;
        }, attempts: 3);

        return new UsuarioResource($miembro->load('categoria'));
    }

    /**
     * POST /api/admin/usuarios/{usuario}/reactivar (reactivarUsuario). Vacía fecha_baja y lo
     * registra en el historial, en una transacción. Las inscripciones canceladas por la baja no
     * se recuperan, y las sesiones de antes de la baja tampoco: la baja las cerró.
     */
    public function reactivar(ReactivarUsuarioRequest $request, Usuario $usuario, Historial $historial): UsuarioResource
    {
        /** @var Usuario $administrador */
        $administrador = $request->user();
        $motivo = $request->validated('motivo');

        /* No hace falta comprobar si es el propio administrador: el middleware activo garantiza que
        está activo, así que ese caso ya da usuario_activo. */
        $miembro = DB::transaction(function () use ($usuario, $administrador, $motivo, $historial) {
            /* Como en la baja: dos reactivaciones a la vez no dejan dos entradas en el historial. */
            $miembro = Usuario::query()->lockForUpdate()->findOrFail($usuario->getKey());

            if ($miembro->estaActivo()) {
                throw new OperacionNoPermitida(CodigoOperacion::UsuarioActivo, 'El miembro no está dado de baja.');
            }

            $miembro->update(['fecha_baja' => null]);
            $historial->registrar($administrador, TipoAccion::ReactivarMiembro, $motivo, [$miembro]);

            return $miembro;
        });

        return new UsuarioResource($miembro->load('categoria'));
    }

    /**
     * PUT /api/admin/usuarios/{usuario}/contrasena-provisional (asignarContrasenaProvisional).
     * Responde 204 sin cuerpo. También a un miembro de baja: el login le sigue respondiendo 403.
     * No queda en el historial.
     */
    public function asignarContrasenaProvisional(AsignarContrasenaProvisionalRequest $request, Usuario $usuario, Sesiones $sesiones): Response
    {
        /* Esta operación no pide la contraseña actual. Si un administrador pudiera usarla sobre sí
        mismo, quien le robara la sesión podría quedarse con la cuenta. Para la suya está
        cambiarMiContrasena, que sí la pide. */
        if ($usuario->is($request->user())) {
            throw new OperacionNoPermitida(
                CodigoOperacion::AccionSobreUnoMismo,
                'No puedes asignarte una contraseña provisional. Cambia la tuya desde tu perfil.',
            );
        }

        /* En una transacción, para que no quede la contraseña nueva con las sesiones antiguas
        abiertas. El cast "hashed" del modelo la guarda cifrada. */
        DB::transaction(function () use ($usuario, $request, $sesiones) {
            $usuario->update(['password' => $request->validated('contrasena_provisional')]);
            $sesiones->cerrarTodas($usuario);
        });

        return response()->noContent();
    }
}
