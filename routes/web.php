<?php

use App\Http\Controllers\Web\AdminController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CatalogoController;
use App\Http\Controllers\Web\ComprobanteController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\EquipoController;
use App\Http\Controllers\Web\InicioController;
use App\Http\Controllers\Web\ManifestController;
use App\Http\Controllers\Web\OperacionController;
use App\Http\Controllers\Web\PlataformaController;
use App\Http\Controllers\Web\ReservaController;
use App\Models\Empresa;
use Illuminate\Support\Facades\Route;

/*
| Pantallas web (Blade). Usan la misma lógica que la API (ReservaService),
| pero con sesión de navegador en lugar de token.
|
| Multitenant (RF-47 a RF-50): cada empresa vive en /e/{empresa}/...
| El middleware IdentificarEmpresa lee {empresa} y aísla sus datos.
*/

// =====================================================================
// Plataforma (sin empresa)
// =====================================================================
Route::get('/', [PlataformaController::class, 'inicio'])->name('plataforma.inicio');
Route::get('manifest.webmanifest', ManifestController::class)->name('plataforma.manifest'); // RF-51
Route::get('verificar/{comprobante:token}', [ComprobanteController::class, 'verificar'])->whereUuid('comprobante')->middleware('throttle:30,1')->name('comprobantes.verificar');

Route::prefix('plataforma')->name('plataforma.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [PlataformaController::class, 'mostrarLogin'])->name('login');
        Route::post('login', [PlataformaController::class, 'login'])->middleware('throttle:login');
    });

    // RF-50: solo el superadministrador de la plataforma
    Route::middleware(['auth', 'rol:superadmin'])->group(function () {
        Route::get('/', [PlataformaController::class, 'panel'])->name('panel');
        Route::post('empresas', [PlataformaController::class, 'crearEmpresa'])->name('empresas.store');
        // {negocio} y no {empresa}: {empresa} es solo para la dirección /e/{empresa} (lo lee IdentificarEmpresa)
        Route::patch('empresas/{negocio}/estado', [PlataformaController::class, 'cambiarEstado'])->name('empresas.estado');
        Route::post('logout', [PlataformaController::class, 'logout'])->name('logout');
    });
});

// Las direcciones de antes (/login, /reservas/5...) llevan a la empresa principal:
// así siguen funcionando los enlaces de los correos que ya se enviaron.
Route::get('{ruta}', function (string $ruta) {
    $consulta = request()->getQueryString();

    return redirect('/e/'.Empresa::PRINCIPAL.'/'.$ruta.($consulta ? '?'.$consulta : ''));
})->where('ruta', '(login|registro|dashboard|catalogo|mis-reservas|operaciones|reservas|equipos|comprobantes|admin)(/.*)?')
    ->name('direccion-anterior');

// =====================================================================
// Cada empresa (tenant): /e/{empresa}/...
// =====================================================================
Route::prefix('e/{empresa}')->where(['empresa' => '[a-z0-9-]+'])->group(function () {

    // ---------- Públicas ----------
    Route::get('/', InicioController::class)->name('inicio');
    Route::get('manifest.webmanifest', ManifestController::class)->name('manifest'); // RF-51: PWA de la empresa
    Route::get('equipos/{equipo}', [EquipoController::class, 'show'])->whereNumber('equipo')->name('equipos.show');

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

});
