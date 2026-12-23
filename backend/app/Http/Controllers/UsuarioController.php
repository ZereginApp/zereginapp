<?php

namespace App\Http\Controllers;

use App\Enums\CodigoOperacion;
use App\Exceptions\OperacionNoPermitida;
use App\Http\Requests\CrearUsuarioRequest;
use App\Http\Requests\ListarUsuariosRequest;
use App\Http\Requests\ModificarUsuarioRequest;
use App\Http\Resources\UsuarioResource;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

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
}
