<?php

namespace App\Http\Controllers\Web;

use App\Enums\EstadoEquipo;
use App\Enums\EstadoReserva;
use App\Enums\RolUsuario;
use App\Http\Controllers\Controller;
use App\Models\Equipo;
use App\Models\Reserva;
use App\Models\User;
use App\Services\ReporteService;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** RF-37: panel de inicio, distinto para cada rol. */
class DashboardController extends Controller
{
    public function __invoke(Request $request, ReporteService $reportes): View
    {
        return match ($request->user()->rol) {
            RolUsuario::CLIENTE => $this->cliente($request->user()),
            RolUsuario::EMPLEADO => $this->empleado(),
            RolUsuario::ADMIN => $this->admin($reportes),
        };
    }

    /** Lo primero que ve el cliente es lo que tiene que hacer ahora. */
    private function cliente(User $cliente): View
    {
        $urgencia = [EstadoReserva::RETRASADA, EstadoReserva::PENDIENTE_PAGO, EstadoReserva::EN_CURSO, EstadoReserva::CONFIRMADA, EstadoReserva::DEVUELTA];
        $vigentes = $cliente->reservas()->with('items.equipo.categoria')->whereIn('estado', $urgencia)->get()
            // Si el plazo de pago venció, la tarea automática la expira en el siguiente minuto
            ->reject(fn (Reserva $r) => $r->estado === EstadoReserva::PENDIENTE_PAGO && $r->expira_en->isPast())
            ->sortBy(fn (Reserva $r) => [
                array_search($r->estado, $urgencia, true),
                ($r->estado === EstadoReserva::CONFIRMADA ? $r->fecha_inicio : $r->fecha_fin)->timestamp,
            ])
            ->map(fn (Reserva $r) => ['reserva' => $r, ...$this->siguientePaso($r)])
            ->values();
        $conDeposito = $vigentes->pluck('reserva')->where('estado', '!=', EstadoReserva::PENDIENTE_PAGO);
        $deuda = (float) $cliente->deuda;

        return view('dashboard.cliente', [
            'principal' => $vigentes->first(),
            'otras' => $vigentes->slice(1)->values(),
            'deuda' => $deuda,
            'tarjetas' => [
                ['valor' => $vigentes->count(), 'texto' => 'Reservas vigentes', 'color' => 'azul', 'icono' => 'calendario'],
                ['valor' => $vigentes->pluck('reserva')->where('estado', EstadoReserva::PENDIENTE_PAGO)->count(), 'texto' => 'Por pagar', 'color' => 'amarillo', 'icono' => 'tarjeta'],
                ['valor' => '$ '.number_format((float) $conDeposito->sum('total_deposito'), 2), 'texto' => 'Depósito en garantía', 'color' => 'morado', 'icono' => 'escudo'],
                ['valor' => '$ '.number_format($deuda, 2), 'texto' => 'Deuda pendiente', 'color' => $deuda > 0 ? 'rojo' : 'verde', 'icono' => 'dinero'],
            ],
            'libres' => Equipo::with('categoria')->where('estado', EstadoEquipo::DISPONIBLE)
                ->whereNotIn('id', Equipo::idsOcupadosHoy())
                // No se recomienda lo que el almacén todavía está revisando
                ->whereDoesntHave('reservaItems.reserva', fn ($q) => $q->where('estado', EstadoReserva::DEVUELTA))
                ->orderBy('id')->get()
                // Variado: primero uno de cada categoría
                ->groupBy('categoria_id')->flatMap(fn (Collection $g) => $g->values()->map(fn ($e, $i) => ['orden' => $i, 'equipo' => $e]))
                ->sortBy('orden')->take(4)->pluck('equipo'),
            'reservas' => $cliente->reservas()->with('items.equipo')->latest('id')->limit(5)->get(),
        ]);
    }

    /** @return array{titulo: string, detalle: string, boton: string, urgente: bool} */
    private function siguientePaso(Reserva $r): array
    {
        $atraso = (int) max(0, $r->fecha_fin->diffInDays(today(), false));
        $enManos = in_array($r->estado, [EstadoReserva::EN_CURSO, EstadoReserva::RETRASADA], true);

        [$titulo, $detalle, $boton, $urgente] = match (true) {
            $r->estado === EstadoReserva::PENDIENTE_PAGO => ['Paga antes de las '.$r->expira_en->format('H:i'), 'Si no pagas a tiempo, la reserva se cancela sola y los equipos quedan libres.', 'Pagar $ '.number_format($r->totalAPagar(), 2), true],
            $enManos && $atraso > 0 => ['Debías devolver hace '.$atraso.($atraso === 1 ? ' día' : ' días'), 'Devuelve los equipos cuanto antes: la multa aumenta cada día.', 'Ver reserva', true],
            $enManos => ['Devuelve '.$this->cuando($r->fecha_fin), 'Entrégalos en el almacén hasta el '.$r->fecha_fin->format('d/m/Y').' para recuperar tu depósito.', 'Ver reserva', $r->fecha_fin->isToday()],
            $r->estado === EstadoReserva::CONFIRMADA => ['Recoge '.($r->fecha_inicio->isPast() ? 'hoy' : $this->cuando($r->fecha_inicio)), 'Tu reserva está pagada. Te esperamos en el almacén.', 'Ver reserva', false],
            default => ['Estamos revisando tus equipos', 'Al terminar te devolvemos el depósito, menos multas o daños si los hubo.', 'Ver reserva', false],
        };

        return compact('titulo', 'detalle', 'boton', 'urgente');
    }

    private function cuando(CarbonInterface $fecha): string
    {
        $dias = (int) today()->diffInDays($fecha, false);

        return match (true) {
            $dias <= 0 => 'hoy',
            $dias === 1 => 'mañana',
            default => "en {$dias} días",
        };
    }

    /** El trabajo de hoy en tres columnas, con su botón, y la agenda de la semana. */
    private function empleado(): View
    {
        $base = fn () => Reserva::with(['cliente', 'items.equipo.categoria']);
        $afuera = $base()->sinDevolver()->orderBy('fecha_fin')->get();
        $porEntregar = $base()->where('estado', EstadoReserva::CONFIRMADA)->orderBy('fecha_inicio')->get();

        $entregar = $porEntregar->filter(fn (Reserva $r) => $r->fecha_inicio->lte(today()))->values();
        $recibir = $afuera->filter(fn (Reserva $r) => $r->fecha_fin->lte(today()))->values();
        $inspeccionar = $base()->where('estado', EstadoReserva::DEVUELTA)->orderBy('devuelto_en')->get();

        return view('dashboard.empleado', [
            'tareas' => $entregar->count() + $recibir->count() + $inspeccionar->count(),
            'tarjetas' => [
                ['valor' => $entregar->count(), 'texto' => 'Por entregar hoy', 'color' => 'azul', 'icono' => 'camion'],
                ['valor' => $recibir->count(), 'texto' => 'Por recibir hoy', 'color' => 'morado', 'icono' => 'devolver'],
                ['valor' => $inspeccionar->count(), 'texto' => 'Por inspeccionar', 'color' => 'naranja', 'icono' => 'escudo'],
                ['valor' => $afuera->sum(fn (Reserva $r) => $r->items->count()), 'texto' => 'Equipos con clientes', 'color' => 'verde', 'icono' => 'caja'],
            ],
            'columnas' => [
                ['titulo' => 'Entregar', 'icono' => 'camion', 'color' => 'azul', 'accion' => 'entregar', 'vacio' => 'No hay entregas para hoy.', 'reservas' => $entregar],
                ['titulo' => 'Recibir', 'icono' => 'devolver', 'color' => 'morado', 'accion' => 'devolver', 'vacio' => 'Nadie tiene que devolver hoy.', 'reservas' => $recibir],
                ['titulo' => 'Inspeccionar', 'icono' => 'escudo', 'color' => 'naranja', 'accion' => 'inspeccion', 'vacio' => 'No hay equipos por revisar.', 'reservas' => $inspeccionar],
            ],
            'agenda' => collect(range(1, 7))->map(fn (int $n) => [
                'dia' => today()->addDays($n),
                'entregas' => $porEntregar->filter(fn (Reserva $r) => $r->fecha_inicio->isSameDay(today()->addDays($n)))->values(),
                'devoluciones' => $afuera->filter(fn (Reserva $r) => $r->fecha_fin->isSameDay(today()->addDays($n)))->values(),
            ]),
        ]);
    }

    private function admin(ReporteService $reportes): View
    {
        $base = Reserva::with(['cliente', 'items.equipo']);
        $mes = $reportes->ingresos(today()->startOfMonth()->toDateString(), today()->toDateString());

        return view('dashboard.admin', [
            'tarjetas' => [
                ['valor' => Equipo::where('estado', EstadoEquipo::DISPONIBLE)->count(), 'texto' => 'Equipos operativos', 'color' => 'morado', 'icono' => 'caja'],
                ['valor' => (clone $base)->whereIn('estado', EstadoReserva::valoresActivos())->count(), 'texto' => 'Reservas activas', 'color' => 'azul', 'icono' => 'calendario'],
                ['valor' => (clone $base)->where('estado', EstadoReserva::RETRASADA)->count(), 'texto' => 'Retrasadas', 'color' => 'rojo', 'icono' => 'alerta'],
                ['valor' => '$ '.number_format($mes['resumen']['ingresos_del_negocio'], 2), 'texto' => 'Ingresos del mes', 'color' => 'verde', 'icono' => 'dinero'],
            ],
            'ingresosPorMes' => $reportes->ingresosPorMes(),
            'reservas' => (clone $base)->latest('id')->limit(8)->get(),
        ]);
    }
}
