<?php

use App\Http\Controllers\CatalogoTareasController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\CoberturaController;
use App\Http\Controllers\HistorialController;
use App\Http\Controllers\InscripcionController;
use App\Http\Controllers\ParticipanteController;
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
    Route::get('/yo/inscripciones', [InscripcionController::class, 'listar']);

    /* Catálogos de solo lectura, para filtros y formularios. */
    Route::get('/categorias', [CategoriaController::class, 'listar']);
    Route::get('/tipos-tarea', [TipoTareaController::class, 'listar']);

    /* Tareas que ven los miembros, sin borradores. */
    Route::get('/tareas', [CatalogoTareasController::class, 'listar']);
    Route::get('/tareas/ocupacion', [CatalogoTareasController::class, 'ocupacion']);
    /* Solo números, para que no capture /tareas/ocupacion. */
    Route::get('/tareas/{tarea}', [CatalogoTareasController::class, 'mostrar'])->whereNumber('tarea');
    Route::post('/tareas/{tarea}/inscripcion', [InscripcionController::class, 'inscribirse'])->whereNumber('tarea');
    Route::delete('/tareas/{tarea}/inscripcion', [InscripcionController::class, 'cancelar'])->whereNumber('tarea');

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

        Route::get('/tareas/{tarea}/participantes', [ParticipanteController::class, 'listar']);
        Route::post('/tareas/{tarea}/participantes', [ParticipanteController::class, 'anadir']);
        Route::post('/tareas/{tarea}/participantes/{usuario}/mover', [ParticipanteController::class, 'mover']);
        Route::post('/tareas/{tarea}/participantes/{usuario}/baja', [ParticipanteController::class, 'darDeBaja']);

        Route::get('/cobertura', [CoberturaController::class, 'obtener']);

        /* Solo lectura: el historial no se modifica ni se borra. */
        Route::get('/historial', [HistorialController::class, 'listar']);
    });
});
