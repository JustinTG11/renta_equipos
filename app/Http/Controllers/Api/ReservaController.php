<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoReserva;
use App\Enums\MetodoPago;
use App\Http\Controllers\Controller;
use App\Http\Requests\CambiarEstadoReservaRequest;
use App\Http\Requests\CancelarRequest;
use App\Http\Requests\CrearReservaRequest;
use App\Http\Requests\InspeccionRequest;
use App\Http\Requests\PagarRequest;
use App\Http\Resources\ReservaResource;
use App\Models\Reserva;
use App\Services\ReservaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/** Módulos 3 y 4: reservas y operación. Solo valida y delega en ReservaService. */
class ReservaController extends Controller
{
    public function __construct(private readonly ReservaService $servicio) {}

    /** RF-18 (cliente: las suyas) y RF-19 (personal: todas, con filtros). */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filtros = $request->validate([
            'estado' => ['nullable', Rule::enum(EstadoReserva::class)],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d'],
            'cliente_id' => ['nullable', 'integer'],
        ]);
        $usuario = $request->user();

        $reservas = Reserva::with(['cliente', 'items.equipo'])
            ->when(! $usuario->esPersonal(), fn ($q) => $q->where('cliente_id', $usuario->id))
            ->when($usuario->esPersonal() && isset($filtros['cliente_id']), fn ($q) => $q->where('cliente_id', $filtros['cliente_id']))
            ->when($filtros['estado'] ?? null, fn ($q, $estado) => $q->where('estado', $estado))
            ->when($filtros['desde'] ?? null, fn ($q, $d) => $q->where('fecha_fin', '>=', $d))
            ->when($filtros['hasta'] ?? null, fn ($q, $h) => $q->where('fecha_inicio', '<=', $h))
            ->latest('id')
            ->paginate(15);

        return ReservaResource::collection($reservas);
    }

    public function store(CrearReservaRequest $request): JsonResponse
    {
        $reserva = $this->servicio->crear(
            $request->user(),
            $request->equipos,
            $request->fecha_inicio,
            $request->fecha_fin,
        );

        return $this->respuesta($reserva, 201, 'Reserva creada. Tienes '.config('alquiler.plazo_pago_minutos').' minutos para pagar.');
    }

    public function show(Request $request, Reserva $reserva): JsonResponse
    {
        Gate::authorize('view', $reserva);

        return $this->respuesta($reserva);
    }

    public function pagar(PagarRequest $request, Reserva $reserva): JsonResponse
    {
        Gate::authorize('pagar', $reserva);
        $reserva = $this->servicio->pagar($reserva, $request->user(), MetodoPago::from($request->metodo), $request->referencia, $request->empresa());

        return $this->respuesta($reserva, 200, 'Pago registrado. Reserva confirmada.');
    }

    public function cancelar(CancelarRequest $request, Reserva $reserva): JsonResponse
    {
        Gate::authorize('cancelar', $reserva);
        $reserva = $this->servicio->cancelar($reserva, $request->user(), $request->motivo);

        return $this->respuesta($reserva, 200, "Reserva cancelada. Reembolso: $ {$reserva->monto_reembolso}");
    }

    public function entregar(Request $request, Reserva $reserva): JsonResponse
    {
        $reserva = $this->servicio->entregar($reserva, $request->user());

        return $this->respuesta($reserva, 200, 'Equipos entregados.');
    }

    public function devolver(Request $request, Reserva $reserva): JsonResponse
    {
        $reserva = $this->servicio->devolver($reserva, $request->user());
        $mensaje = $reserva->dias_atraso > 0
            ? "Devolución registrada con {$reserva->dias_atraso} día(s) de atraso. Multa: $ {$reserva->multa_retraso}"
            : 'Devolución registrada a tiempo.';

        return $this->respuesta($reserva, 200, $mensaje.' Falta la inspección.');
    }

    /**
     * PUT /reservas/{id}/estado: una sola ruta para los cambios de estado manuales
     * (la guía U4 T1 la llama PUT /pedidos/{id}/estado). Reutiliza entregar, devolver y cancelar,
     * así que las reglas de negocio y los permisos son los mismos que en esas rutas.
     */
    public function cambiarEstado(CambiarEstadoReservaRequest $request, Reserva $reserva): JsonResponse
    {
        $estado = $request->estado();

        // Entregar y devolver son tareas del personal (igual que la ruta con middleware rol:empleado,admin)
        if ($estado !== EstadoReserva::CANCELADA && ! $request->user()->esPersonal()) {
            throw new AccessDeniedHttpException;
        }

        return match ($estado) {
            EstadoReserva::EN_CURSO => $this->entregar($request, $reserva),
            EstadoReserva::DEVUELTA => $this->devolver($request, $reserva),
            EstadoReserva::CANCELADA => $this->cancelar($request, $reserva),
        };
    }

    public function inspeccionar(InspeccionRequest $request, Reserva $reserva): JsonResponse
    {
        $reserva = $this->servicio->inspeccionar($reserva, $request->user(), $request->validated('inspecciones'));
        $mensaje = (float) $reserva->monto_deuda > 0
            ? "Reserva cerrada. El cliente debe $ {$reserva->monto_deuda}."
            : "Reserva cerrada. Reembolso al cliente: $ {$reserva->monto_reembolso}.";

        return $this->respuesta($reserva, 200, $mensaje);
    }

    private function respuesta(Reserva $reserva, int $status = 200, ?string $mensaje = null): JsonResponse
    {
        $reserva->refresh()->load(['cliente', 'items.equipo', 'items.inspeccion.danos', 'pagos', 'comprobantes', 'historial.usuario']);

        return response()->json(array_filter([
            'message' => $mensaje,
            'data' => new ReservaResource($reserva),
        ]), $status);
    }
}
