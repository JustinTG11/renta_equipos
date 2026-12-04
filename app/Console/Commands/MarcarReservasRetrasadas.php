<?php

namespace App\Console\Commands;

use App\Services\ReservaService;
use Illuminate\Console\Command;

/** RF-30 */
class MarcarReservasRetrasadas extends Command
{
    protected $signature = 'reservas:marcar-retrasadas';

    protected $description = 'Pasa a RETRASADA las reservas en curso cuya fecha de fin ya pasó';

    public function handle(ReservaService $servicio): int
    {
        $cantidad = $servicio->marcarRetrasadas();
        $this->info("Reservas marcadas como retrasadas: {$cantidad}");

        return self::SUCCESS;
    }
}
