<?php

namespace App\Console\Commands;

use App\Enums\EstadoReserva;
use App\Models\Reserva;
use App\Services\ComprobanteService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** RF-45: crea las facturas simuladas de las reservas pagadas antes de que existiera esta función. No envía correos. */
class EmitirComprobantesFaltantes extends Command
{
    protected $signature = 'comprobantes:emitir-faltantes';

    protected $description = 'Emite la factura simulada de las reservas pagadas que no la tienen';

    public function handle(ComprobanteService $servicio): int
    {
        $reservas = Reserva::with('cliente')->whereNotNull('pagado_en')->whereDoesntHave('comprobantes')->orderBy('pagado_en')->get();

        foreach ($reservas as $reserva) {
            DB::transaction(function () use ($servicio, $reserva) {
                $servicio->emitirPorPago($reserva, fecha: $reserva->pagado_en);

                if ($reserva->estado === EstadoReserva::CANCELADA) {
                    // El reembolso incluye el depósito completo, que no se factura.
                    $servicio->emitirNotaCredito($reserva, round((float) $reserva->monto_reembolso - (float) $reserva->total_deposito, 2), $reserva->cancelado_en);
                }
            });
        }

        $this->info("Comprobantes emitidos para {$reservas->count()} reserva(s).");

        return self::SUCCESS;
    }
}
