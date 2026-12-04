<?php

namespace App\Http\Controllers\Web;

use App\Enums\EstadoEquipo;
use App\Enums\EstadoReserva;
use App\Enums\RolUsuario;
use App\Http\Controllers\Controller;
use App\Models\Equipo;
use App\Models\Reserva;
use App\Services\ReporteService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Panel de inicio: muestra tarjetas distintas según el rol. */
class DashboardController extends Controller
{
    public function __invoke(Request $request, ReporteService $reportes): View
    {
        $usuario = $request->user();

        if ($usuario->rol === RolUsuario::CLIENTE) {
            $reservas = $usuario->reservas()->with('items.equipo')->latest('id');

            return view('dashboard', [
                'tarjetas' => [
                    ['valor' => (clone $reservas)->whereIn('estado', EstadoReserva::valoresActivos())->count(), 'texto' => 'Reservas activas', 'color' => 'azul', 'icono' => 'calendario'],
                    ['valor' => (clone $reservas)->where('estado', EstadoReserva::PENDIENTE_PAGO)->count(), 'texto' => 'Por pagar', 'color' => 'amarillo', 'icono' => 'tarjeta'],
                    ['valor' => 'S/ '.number_format((float) $usuario->deuda, 2), 'texto' => 'Deuda pendiente', 'color' => (float) $usuario->deuda > 0 ? 'rojo' : 'verde', 'icono' => 'dinero'],
                ],
                'titulo' => 'Mis últimas reservas',
                'reservas' => (clone $reservas)->limit(5)->get(),
                'accion' => ['texto' => 'Reservar equipos', 'ruta' => route('catalogo')],
                'mensaje' => 'Encuentra cámaras, herramientas e instrumentos para tu próximo proyecto.',
            ]);
        }

        $base = Reserva::with(['cliente', 'items.equipo']);

        if ($usuario->rol === RolUsuario::EMPLEADO) {
            return view('dashboard', [
                'tarjetas' => [
                    ['valor' => (clone $base)->where('estado', EstadoReserva::CONFIRMADA)->whereDate('fecha_inicio', '<=', today())->count(), 'texto' => 'Por entregar hoy', 'color' => 'azul', 'icono' => 'camion'],
                    ['valor' => (clone $base)->whereIn('estado', [EstadoReserva::EN_CURSO, EstadoReserva::RETRASADA])->count(), 'texto' => 'Equipos afuera', 'color' => 'morado', 'icono' => 'reloj'],
                    ['valor' => (clone $base)->where('estado', EstadoReserva::DEVUELTA)->count(), 'texto' => 'Por inspeccionar', 'color' => 'naranja', 'icono' => 'escudo'],
                ],
                'titulo' => 'Reservas que requieren atención',
                'reservas' => (clone $base)->whereIn('estado', [EstadoReserva::CONFIRMADA, EstadoReserva::EN_CURSO, EstadoReserva::RETRASADA, EstadoReserva::DEVUELTA])->orderBy('fecha_inicio')->limit(8)->get(),
                'accion' => ['texto' => 'Ir a operaciones', 'ruta' => route('operaciones')],
                'mensaje' => 'Esto es lo que toca hoy en el almacén: entregas, devoluciones e inspecciones.',
            ]);
        }

        // Administrador
        $mes = $reportes->ingresos(today()->startOfMonth()->toDateString(), today()->toDateString());

        return view('dashboard', [
            'tarjetas' => [
                ['valor' => Equipo::where('estado', EstadoEquipo::DISPONIBLE)->count(), 'texto' => 'Equipos operativos', 'color' => 'morado', 'icono' => 'caja'],
                ['valor' => (clone $base)->whereIn('estado', EstadoReserva::valoresActivos())->count(), 'texto' => 'Reservas activas', 'color' => 'azul', 'icono' => 'calendario'],
                ['valor' => (clone $base)->where('estado', EstadoReserva::RETRASADA)->count(), 'texto' => 'Retrasadas', 'color' => 'rojo', 'icono' => 'alerta'],
                ['valor' => 'S/ '.number_format($mes['resumen']['ingresos_del_negocio'], 2), 'texto' => 'Ingresos del mes', 'color' => 'verde', 'icono' => 'dinero'],
            ],
            'ingresosPorMes' => $reportes->ingresosPorMes(),
            'titulo' => 'Últimas reservas',
            'reservas' => (clone $base)->latest('id')->limit(8)->get(),
            'accion' => ['texto' => 'Ver reportes', 'ruta' => route('admin.reportes')],
            'mensaje' => 'Así va el negocio: inventario, reservas activas e ingresos del mes.',
        ]);
    }
}
