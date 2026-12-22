<?php

namespace App\Jobs;

use App\Models\Comprobante;
use App\Services\ComprobanteService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Genera el PDF del comprobante y lo envía por correo en segundo plano.
 * Con QUEUE_CONNECTION=redis lo procesa el servicio "worker" de Docker;
 * con QUEUE_CONNECTION=sync se ejecuta al momento, como antes.
 */
class EnviarComprobante implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(public readonly Comprobante $comprobante) {}

    public function handle(ComprobanteService $servicio): void
    {
        $estado = $servicio->enviar($this->comprobante);

        Log::info('Comprobante procesado en la cola', [
            'comprobante_id' => $this->comprobante->id,
            'correo' => $estado->value,
        ]);
    }
}
