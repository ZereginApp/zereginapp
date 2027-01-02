<?php

use App\Http\Controllers\CatalogoTareasController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\SesionController;
use App\Http\Controllers\TareaController;
use App\Http\Controllers\TipoTareaController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

/* GET /sanctum/csrf-cookie lo registra Sanctum. */

/* Inicio de sesión. Se utiliza el limitador 'login' definido en AppServiceProvider. */
Route::post('/login', [SesionController::class, 'iniciarSesion'])->middleware('throttle:login');

/* Rutas que exigen sesión y que el usuario no esté dado de baja. */
Route::middleware(['auth:sanctum', 'activo'])->group(function () {
    Route::post('/logout', [SesionController::class, 'cerrarSesion']);
    Route::get('/yo', [PerfilController::class, 'mostrar']);
    Route::patch('/yo', [PerfilController::class, 'modificar']);

    /* Limitador 'cambiar-contrasena' definido en AppServiceProvider: solo cuenta los fallos. */
    Route::put('/yo/contrasena', [PerfilController::class, 'cambiarContrasena'])->middleware('throttle:cambiar-contrasena');

    /* Catálogos de solo lectura, para filtros y formularios. */
    Route::get('/categorias', [CategoriaController::class, 'listar']);
    Route::get('/tipos-tarea', [TipoTareaController::class, 'listar']);

    /* Tareas que ven los miembros, sin borradores. */
    Route::get('/tareas', [CatalogoTareasController::class, 'listar']);
    /* Va antes que /tareas/{tarea}: si no, Laravel buscaría una tarea con id "ocupacion" y
    respondería 404. Al añadir esa ruta (F5.2), restringir {tarea} con whereNumber('tarea'), para
    que el orden deje de importar. */
    Route::get('/tareas/ocupacion', [CatalogoTareasController::class, 'ocupacion']);

    Route::middleware('admin')->prefix('/admin')->group(function () {
        /* Rutas de administración /api/admin/... . */

        /* El nombre del parámetro coincide con el del método del controlador
        para que route model binding cargue el modelo, o responda 404 si no existe. */
        Route::post('/categorias', [CategoriaController::class, 'crear']);
        Route::patch('/categorias/{categoria}', [CategoriaController::class, 'modificar']);
        Route::delete('/categorias/{categoria}', [CategoriaController::class, 'eliminar']);
        Route::post('/tipos-tarea', [TipoTareaController::class, 'crear']);
        Route::patch('/tipos-tarea/{tipoTarea}', [TipoTareaController::class, 'modificar']);
        Route::delete('/tipos-tarea/{tipoTarea}', [TipoTareaController::class, 'eliminar']);

        Route::get('/usuarios', [UsuarioController::class, 'listar']);
        Route::post('/usuarios', [UsuarioController::class, 'crear']);
        Route::get('/usuarios/{usuario}', [UsuarioController::class, 'mostrar']);
        Route::patch('/usuarios/{usuario}', [UsuarioController::class, 'modificar']);
        Route::post('/usuarios/{usuario}/baja', [UsuarioController::class, 'darDeBaja']);
        Route::post('/usuarios/{usuario}/reactivar', [UsuarioController::class, 'reactivar']);
        Route::put('/usuarios/{usuario}/contrasena-provisional', [UsuarioController::class, 'asignarContrasenaProvisional']);

        Route::get('/tareas', [TareaController::class, 'listar']);
        Route::post('/tareas', [TareaController::class, 'crear']);
        Route::get('/tareas/{tarea}', [TareaController::class, 'mostrar']);
        Route::patch('/tareas/{tarea}', [TareaController::class, 'modificar']);
        Route::delete('/tareas/{tarea}', [TareaController::class, 'eliminar']);
        Route::post('/tareas/{tarea}/publicar', [TareaController::class, 'publicar']);
        Route::post('/tareas/{tarea}/cancelar', [TareaController::class, 'cancelar']);
    });
});
