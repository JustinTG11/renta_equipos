<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoriaController;
use App\Http\Controllers\Api\EquipoController;
use App\Http\Controllers\Api\ReporteController;
use App\Http\Controllers\Api\ReservaController;
use App\Http\Controllers\Api\UsuarioController;
use Illuminate\Support\Facades\Route;

/*
| Todas las rutas tienen el prefijo /api/e/{empresa} (por ejemplo: POST /api/e/renta-equipos/auth/login).
| Multitenant: el token de una empresa no sirve en otra (RF-48).
*/

Route::prefix('e/{empresa}')->where(['empresa' => '[a-z0-9-]+'])->group(function () {

    // ---------- Públicas ----------
    Route::post('auth/registro', [AuthController::class, 'registro']);
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::get('categorias', [CategoriaController::class, 'index']);
    Route::get('equipos', [EquipoController::class, 'index']);
    Route::get('equipos/{equipo}', [EquipoController::class, 'show']);
    Route::get('equipos/{equipo}/disponibilidad', [EquipoController::class, 'disponibilidad']);

    // ---------- Requieren token ----------
    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('perfil', [AuthController::class, 'perfil']);

        // Cliente
        Route::middleware('rol:cliente')->group(function () {
            Route::post('perfil/pagar-deuda', [AuthController::class, 'pagarDeuda']);
            Route::post('reservas', [ReservaController::class, 'store']);
            Route::post('reservas/{reserva}/pagar', [ReservaController::class, 'pagar']);
        });

        // Cliente (las suyas) y personal (todas)
        Route::get('reservas', [ReservaController::class, 'index']);
        Route::get('reservas/{reserva}', [ReservaController::class, 'show']);
        Route::post('reservas/{reserva}/cancelar', [ReservaController::class, 'cancelar']);

        // Cambio de estado en una sola ruta (EN_CURSO y DEVUELTA solo personal; CANCELADA como /cancelar)
        Route::put('reservas/{reserva}/estado', [ReservaController::class, 'cambiarEstado']);

        // Empleado y administrador: operación
        Route::middleware('rol:empleado,admin')->group(function () {
            Route::post('reservas/{reserva}/entregar', [ReservaController::class, 'entregar']);
            Route::post('reservas/{reserva}/devolver', [ReservaController::class, 'devolver']);
            Route::post('reservas/{reserva}/inspeccion', [ReservaController::class, 'inspeccionar']);
        });

        // Solo administrador
        Route::middleware('rol:admin')->group(function () {
            Route::post('categorias', [CategoriaController::class, 'store']);
            Route::put('categorias/{categoria}', [CategoriaController::class, 'update']);
            Route::delete('categorias/{categoria}', [CategoriaController::class, 'destroy']);

            Route::post('equipos', [EquipoController::class, 'store']);
            Route::put('equipos/{equipo}', [EquipoController::class, 'update']);
            Route::patch('equipos/{equipo}/estado', [EquipoController::class, 'cambiarEstado']);
            Route::post('equipos/{equipo}/imagen', [EquipoController::class, 'subirImagen']);
            Route::delete('equipos/{equipo}/imagen', [EquipoController::class, 'quitarImagen']);

            Route::get('usuarios', [UsuarioController::class, 'index']);
            Route::post('usuarios', [UsuarioController::class, 'store']);
            Route::post('usuarios/{usuario}/bloquear', [UsuarioController::class, 'bloquear']);
            Route::post('usuarios/{usuario}/desbloquear', [UsuarioController::class, 'desbloquear']);

            Route::get('reportes/ingresos', [ReporteController::class, 'ingresos']);
            Route::get('reportes/equipos-mas-alquilados', [ReporteController::class, 'equiposMasAlquilados']);
            Route::get('reportes/reservas-retrasadas', [ReporteController::class, 'retrasadas']);
        });
    });

});
