<?php

namespace App\Http\Controllers\Web;

use App\Enums\EstadoReserva;
use App\Enums\SeveridadDano;
use App\Http\Controllers\Controller;
use App\Models\Reserva;
use App\Services\ReservaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Pantallas del empleado: entregar, devolver e inspeccionar. */
class OperacionController extends Controller
{
    public function __construct(private readonly ReservaService $servicio) {}

    public function index(Request $request): View
    {
        $estado = $request->validate(['estado' => ['nullable', Rule::enum(EstadoReserva::class)]])['estado'] ?? null;
        $porDefecto = [EstadoReserva::CONFIRMADA, EstadoReserva::EN_CURSO, EstadoReserva::RETRASADA, EstadoReserva::DEVUELTA];

        $reservas = Reserva::with(['cliente', 'items.equipo'])
            ->when($estado, fn ($q) => $q->where('estado', $estado), fn ($q) => $q->whereIn('estado', $porDefecto))
            ->orderBy('fecha_inicio')
            ->paginate(15)
            ->withQueryString();

        // Cantidad de reservas por estado, para los filtros con contador
        $conteos = Reserva::selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado');

        return view('operaciones.index', [
            'reservas' => $reservas,
            'estado' => $estado,
            'conteos' => $conteos,
            'pendientes' => collect($porDefecto)->sum(fn ($e) => $conteos[$e->value] ?? 0),
        ]);
    }

    public function entregar(Request $request, Reserva $reserva): RedirectResponse
    {
        $this->servicio->entregar($reserva, $request->user());

        return back()->with('ok', "Reserva {$reserva->codigo}: equipos entregados al cliente.");
    }

    public function devolver(Request $request, Reserva $reserva): RedirectResponse
    {
        $reserva = $this->servicio->devolver($reserva, $request->user());
        $mensaje = $reserva->dias_atraso > 0
            ? "Devolución registrada con {$reserva->dias_atraso} día(s) de atraso. Multa: S/ ".number_format((float) $reserva->multa_retraso, 2).'.'
            : 'Devolución registrada a tiempo.';

        return redirect()->route('operaciones.inspeccion', $reserva)->with('ok', $mensaje.' Ahora inspecciona los equipos.');
    }

    public function formInspeccion(Reserva $reserva): View|RedirectResponse
    {
        if ($reserva->estado !== EstadoReserva::DEVUELTA) {
            return redirect()->route('reservas.show', $reserva)->with('error', 'Solo se inspeccionan reservas en estado Devuelta.');
        }

        return view('operaciones.inspeccion', [
            'reserva' => $reserva->load(['cliente', 'items.equipo.categoria']),
            'severidades' => SeveridadDano::cases(),
        ]);
    }

    /**
     * El formulario permite registrar un daño por equipo:
     * inspecciones[i][reserva_item_id], [observaciones], [severidad], [descripcion]
     */
    public function inspeccionar(Request $request, Reserva $reserva): RedirectResponse
    {
        $datos = $request->validate([
            'inspecciones' => ['required', 'array', 'min:1'],
            'inspecciones.*.reserva_item_id' => ['required', 'integer'],
            'inspecciones.*.observaciones' => ['nullable', 'string', 'max:1000'],
            'inspecciones.*.severidad' => ['nullable', Rule::enum(SeveridadDano::class)],
            'inspecciones.*.descripcion' => ['nullable', 'required_with:inspecciones.*.severidad', 'string', 'max:255'],
        ], [
            'inspecciones.*.descripcion.required_with' => 'Describe el daño de cada equipo con daños.',
        ]);

        $inspecciones = collect($datos['inspecciones'])->map(fn ($i) => [
            'reserva_item_id' => (int) $i['reserva_item_id'],
            'observaciones' => $i['observaciones'] ?? null,
            'danos' => empty($i['severidad']) ? [] : [['descripcion' => $i['descripcion'], 'severidad' => $i['severidad']]],
        ])->values()->all();

        $reserva = $this->servicio->inspeccionar($reserva, $request->user(), $inspecciones);

        return redirect()->route('reservas.show', $reserva)->with('ok', (float) $reserva->monto_deuda > 0
            ? 'Reserva cerrada. El cliente quedó con una deuda de S/ '.number_format((float) $reserva->monto_deuda, 2).'.'
            : 'Reserva cerrada. Reembolso al cliente: S/ '.number_format((float) $reserva->monto_reembolso, 2).'.');
    }
}
