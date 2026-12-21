<?php

use App\Http\Controllers\PerfilController;
use App\Http\Controllers\SesionController;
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

    Route::middleware('admin')->prefix('/admin')->group(function () {
        /* Rutas de administración /api/admin/... . */
    });
});
