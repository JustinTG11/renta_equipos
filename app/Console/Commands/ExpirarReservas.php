<?php

namespace App\Console\Commands;

use App\Services\ReservaService;
use Illuminate\Console\Command;

/** RF-29 */
class ExpirarReservas extends Command
{
    protected $signature = 'reservas:expirar';

    protected $description = 'Pasa a EXPIRADA las reservas no pagadas dentro del plazo';

    public function handle(ReservaService $servicio): int
    {
        $cantidad = $servicio->expirarVencidas();
        $this->info("Reservas expiradas: {$cantidad}");

        return self::SUCCESS;
    }
}
