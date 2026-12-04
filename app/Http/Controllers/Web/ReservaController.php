<?php

namespace App\Http\Controllers\Web;

use App\Enums\EstadoEquipo;
use App\Enums\MetodoPago;
use App\Http\Controllers\Controller;
use App\Http\Requests\CancelarRequest;
use App\Http\Requests\CrearReservaRequest;
use App\Http\Requests\PagarDeudaRequest;
use App\Http\Requests\PagarRequest;
use App\Models\Equipo;
use App\Models\Reserva;
use App\Services\ComprobanteService;
use App\Services\ReservaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Pantallas del cliente: crear, pagar y cancelar reservas. */
class ReservaController extends Controller
{
    public function __construct(private readonly ReservaService $servicio, private readonly ComprobanteService $comprobantes) {}

    public function index(Request $request): View
    {
        return view('reservas.index', [
            'reservas' => $request->user()->reservas()->with('items.equipo')->latest('id')->paginate(10),
        ]);
    }

    public function create(Request $request): View
    {
        return view('reservas.crear', [
            'equipos' => Equipo::with('categoria')->where('estado', EstadoEquipo::DISPONIBLE)->orderBy('categoria_id')->orderBy('nombre')->get(),
            'seleccionados' => array_map('intval', (array) $request->query('equipos', [])),
            'desde' => $request->query('desde', today()->toDateString()),
            'hasta' => $request->query('hasta', today()->addDays(3)->toDateString()),
        ]);
    }

    public function store(CrearReservaRequest $request): RedirectResponse
    {
        $reserva = $this->servicio->crear($request->user(), $request->equipos, $request->fecha_inicio, $request->fecha_fin);

        return redirect()->route('reservas.show', $reserva)
            ->with('ok', 'Reserva creada. Tienes '.config('alquiler.plazo_pago_minutos').' minutos para pagarla.');
    }

    public function show(Reserva $reserva): View
    {
        Gate::authorize('view', $reserva);

        return view('reservas.show', [
            'reserva' => $reserva->load(['cliente', 'items.equipo.categoria', 'items.inspeccion.danos', 'pagos', 'comprobantes.referencia', 'historial.usuario']),
            'metodos' => MetodoPago::cases(),
        ]);
    }

    /** RF-43: comprobante en PDF, con la liquidación si la reserva ya se cerró. */
    public function comprobante(Reserva $reserva): Response|RedirectResponse
    {
        Gate::authorize('view', $reserva);

        if (! $reserva->tieneComprobante()) {
            return redirect()->route('reservas.show', $reserva)->with('error', 'El comprobante estará disponible cuando la reserva esté pagada.');
        }

        return Pdf::loadView('pdf.comprobante', ['reserva' => $reserva->load(['cliente', 'items.equipo', 'items.inspeccion.danos', 'pagos'])])
            ->setPaper('a4')
            ->setOption('isFontSubsettingEnabled', true) // incluye solo las letras usadas: archivo más liviano
            ->download("comprobante-{$reserva->codigo}.pdf");
    }

    public function pagar(PagarRequest $request, Reserva $reserva): RedirectResponse
    {
        Gate::authorize('pagar', $reserva);
        $reserva = $this->servicio->pagar($reserva, $request->user(), MetodoPago::from($request->metodo), $request->referencia, $request->empresa());

        return redirect()->route('reservas.show', $reserva)
            ->with('ok', 'Pago registrado. Tu reserva está confirmada. '.$this->comprobantes->mensaje($reserva->comprobantes()->first()));
    }

    public function cancelar(CancelarRequest $request, Reserva $reserva): RedirectResponse
    {
        Gate::authorize('cancelar', $reserva);
        $reserva = $this->servicio->cancelar($reserva, $request->user(), $request->motivo);

        return redirect()->route('reservas.show', $reserva)
            ->with('ok', 'Reserva cancelada. Reembolso: $ '.number_format((float) $reserva->monto_reembolso, 2));
    }

    public function pagarDeuda(PagarDeudaRequest $request): RedirectResponse
    {
        $usuario = $this->servicio->pagarDeuda($request->user(), (float) $request->monto, MetodoPago::from($request->metodo), $request->referencia);

        return back()->with('ok', (float) $usuario->deuda > 0
            ? 'Pago registrado. Deuda restante: $ '.number_format((float) $usuario->deuda, 2)
            : 'Deuda saldada. Ya puedes volver a reservar.');
    }
}
