<?php

use App\Http\Controllers\Web\AdminController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CatalogoController;
use App\Http\Controllers\Web\ComprobanteController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\EquipoController;
use App\Http\Controllers\Web\InicioController;
use App\Http\Controllers\Web\OperacionController;
use App\Http\Controllers\Web\ReservaController;
use Illuminate\Support\Facades\Route;

/*
| Pantallas web (Blade). Usan la misma lógica que la API (ReservaService),
| pero con sesión de navegador en lugar de token.
*/

// ---------- Públicas ----------
Route::get('/', InicioController::class)->name('inicio');
Route::get('equipos/{equipo}', [EquipoController::class, 'show'])->whereNumber('equipo')->name('equipos.show');
Route::get('verificar/{comprobante:token}', [ComprobanteController::class, 'verificar'])->whereUuid('comprobante')->middleware('throttle:30,1')->name('comprobantes.verificar');

// ---------- Invitados ----------
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'mostrarLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('registro', [AuthController::class, 'mostrarRegistro'])->name('registro');
    Route::post('registro', [AuthController::class, 'registro']);
});

// ---------- Con sesión iniciada ----------
Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('catalogo', [CatalogoController::class, 'index'])->name('catalogo');

    // Cliente
    Route::middleware('rol:cliente')->group(function () {
        Route::get('mis-reservas', [ReservaController::class, 'index'])->name('reservas.index');
        Route::get('reservas/nueva', [ReservaController::class, 'create'])->name('reservas.create');
        Route::post('reservas', [ReservaController::class, 'store'])->name('reservas.store');
        Route::post('reservas/{reserva}/pagar', [ReservaController::class, 'pagar'])->name('reservas.pagar');
        Route::post('perfil/pagar-deuda', [ReservaController::class, 'pagarDeuda'])->name('deuda.pagar');
    });

    // Cliente (las suyas) y personal
    Route::get('reservas/{reserva}', [ReservaController::class, 'show'])->name('reservas.show');
    Route::get('reservas/{reserva}/comprobante', [ReservaController::class, 'comprobante'])->name('reservas.comprobante');
    Route::post('reservas/{reserva}/cancelar', [ReservaController::class, 'cancelar'])->name('reservas.cancelar');
    Route::get('comprobantes/{comprobante}/pdf', [ComprobanteController::class, 'pdf'])->name('comprobantes.pdf');
    Route::post('comprobantes/{comprobante}/enviar', [ComprobanteController::class, 'enviar'])->middleware('throttle:3,1')->name('comprobantes.enviar');

    // Empleado y administrador
    Route::middleware('rol:empleado,admin')->group(function () {
        Route::get('operaciones', [OperacionController::class, 'index'])->name('operaciones');
        Route::post('reservas/{reserva}/entregar', [OperacionController::class, 'entregar'])->name('operaciones.entregar');
        Route::post('reservas/{reserva}/devolver', [OperacionController::class, 'devolver'])->name('operaciones.devolver');
        Route::get('reservas/{reserva}/inspeccion', [OperacionController::class, 'formInspeccion'])->name('operaciones.inspeccion');
        Route::post('reservas/{reserva}/inspeccion', [OperacionController::class, 'inspeccionar']);
    });

    // Administrador
    Route::middleware('rol:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('equipos', [AdminController::class, 'equipos'])->name('equipos');
        Route::post('equipos', [AdminController::class, 'guardarEquipo'])->name('equipos.store');
        Route::get('equipos/{equipo}/editar', [AdminController::class, 'editarEquipo'])->name('equipos.editar');
        Route::put('equipos/{equipo}', [AdminController::class, 'actualizarEquipo'])->name('equipos.update');
        Route::patch('equipos/{equipo}/estado', [AdminController::class, 'cambiarEstadoEquipo'])->name('equipos.estado');
        Route::post('equipos/{equipo}/imagen', [AdminController::class, 'subirImagen'])->name('equipos.imagen');
        Route::delete('equipos/{equipo}/imagen', [AdminController::class, 'quitarImagen'])->name('equipos.imagen.quitar');
        Route::get('usuarios', [AdminController::class, 'usuarios'])->name('usuarios');
        Route::post('usuarios/{usuario}/bloqueo', [AdminController::class, 'bloquear'])->name('usuarios.bloqueo');
        Route::get('reportes', [AdminController::class, 'reportes'])->name('reportes');
    });
});
