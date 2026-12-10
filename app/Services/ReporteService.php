<?php

namespace App\Services;

use App\Enums\EstadoReserva;
use App\Enums\TipoPago;
use App\Models\Pago;
use App\Models\Reserva;
use App\Models\ReservaItem;
use App\Support\EmpresaActual;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Consultas de los reportes (RF-33 a RF-35). Las usan la API y el panel de administración. */
class ReporteService
{
    /** RF-33: totales de pagos por tipo entre dos fechas. */
    public function ingresos(string $desde, string $hasta): array
    {
        $porTipo = Pago::query()
            ->whereDate('created_at', '>=', $desde)
            ->whereDate('created_at', '<=', $hasta)
            ->groupBy('tipo')
            ->select('tipo', DB::raw('COUNT(*) as cantidad'), DB::raw('SUM(monto) as total'))
            ->get()
            ->mapWithKeys(fn ($fila) => [$fila->tipo->value => [
                'cantidad' => (int) $fila->cantidad,
                'total' => round((float) $fila->total, 2),
            ]]);

        // RN-08: al cancelar, el reembolso incluye el depósito (que nunca fue ingreso) y parte o todo el alquiler.
        $alquilerReembolsado = round((float) Pago::query()
            ->join('reservas', 'reservas.id', '=', 'pagos.reserva_id')
            ->where('pagos.tipo', TipoPago::REEMBOLSO->value)
            ->where('reservas.estado', EstadoReserva::CANCELADA->value)
            ->whereDate('pagos.created_at', '>=', $desde)
            ->whereDate('pagos.created_at', '<=', $hasta)
            ->sum(DB::raw('pagos.monto - reservas.total_deposito')), 2);

        $total = fn (TipoPago $t) => $porTipo[$t->value]['total'] ?? 0;

        return [
            'desde' => $desde,
            'hasta' => $hasta,
            'por_tipo' => $porTipo,
            'resumen' => [
                // Lo que la empresa gana: alquileres + multas + daños − alquileres devueltos por cancelación
                'ingresos_del_negocio' => round($total(TipoPago::ALQUILER) + $total(TipoPago::MULTA) + $total(TipoPago::DANO) - $alquilerReembolsado, 2),
                'alquiler_reembolsado' => $alquilerReembolsado,
                // Dinero que realmente entró y salió de caja
                'entradas_de_caja' => round($total(TipoPago::ALQUILER) + $total(TipoPago::DEPOSITO) + $total(TipoPago::PAGO_DEUDA), 2),
                'salidas_de_caja' => round($total(TipoPago::REEMBOLSO), 2),
            ],
        ];
    }

    /**
     * Ingresos del negocio de los últimos meses, del más antiguo al actual.
     *
     * @return list<array{mes: string, nombre: string, total: float}>
     */
    public function ingresosPorMes(int $meses = 6): array
    {
        return array_map(function (int $atras) {
            $inicio = today()->startOfMonth()->subMonths($atras);

            return [
                'mes' => $inicio->format('Y-m'),
                'nombre' => ucfirst($inicio->locale('es')->translatedFormat('F')),
                'total' => $this->ingresos($inicio->toDateString(), $inicio->copy()->endOfMonth()->toDateString())['resumen']['ingresos_del_negocio'],
            ];
        }, range($meses - 1, 0));
    }

    /** RF-34: equipos más alquilados; si empatan, primero el que generó más ingresos. */
    public function equiposMasAlquilados(int $limite = 10): Collection
    {
        // reserva_items no tiene empresa_id: se filtra por la empresa de la reserva
        return ReservaItem::query()
            ->join('reservas', 'reservas.id', '=', 'reserva_items.reserva_id')
            ->join('equipos', 'equipos.id', '=', 'reserva_items.equipo_id')
            ->when(app(EmpresaActual::class)->id(), fn ($q, $empresa) => $q->where('reservas.empresa_id', $empresa))
            ->whereIn('reservas.estado', [
                EstadoReserva::CONFIRMADA->value, EstadoReserva::EN_CURSO->value, EstadoReserva::RETRASADA->value,
                EstadoReserva::DEVUELTA->value, EstadoReserva::CERRADA->value,
            ])
            ->groupBy('equipos.id', 'equipos.nombre', 'equipos.numero_serie')
            ->select(
                'equipos.id',
                'equipos.nombre',
                'equipos.numero_serie',
                DB::raw('COUNT(*) as veces_alquilado'),
                DB::raw('SUM(reservas.dias) as dias_alquilado'),
                DB::raw('SUM(reserva_items.subtotal) as ingresos'),
            )
            ->orderByDesc('veces_alquilado')
            ->orderByDesc('ingresos') // desempate
            ->orderBy('equipos.id')
            ->limit($limite)
            ->get();
    }

    /** RF-35: reservas retrasadas ahora mismo. */
    public function retrasadas(): Collection
    {
        return Reserva::with(['cliente', 'items.equipo'])
            ->where('estado', EstadoReserva::RETRASADA)
            ->orderBy('fecha_fin')
            ->get();
    }
}
