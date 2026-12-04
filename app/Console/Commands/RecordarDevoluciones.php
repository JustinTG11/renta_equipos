<?php

namespace App\Console\Commands;

use App\Enums\EstadoReserva;
use App\Models\Reserva;
use App\Notifications\RecordatorioDevolucion;
use Illuminate\Console\Command;

/** RF-31 */
class RecordarDevoluciones extends Command
{
    protected $signature = 'reservas:recordar-devolucion';

    protected $description = 'Avisa a los clientes que deben devolver equipos mañana';

    public function handle(): int
    {
        $reservas = Reserva::with(['cliente', 'items.equipo'])
            ->where('estado', EstadoReserva::EN_CURSO)
            ->whereDate('fecha_fin', today()->addDay())
            ->get();

        foreach ($reservas as $reserva) {
            $reserva->cliente->notify(new RecordatorioDevolucion($reserva));
        }

        $this->info("Recordatorios enviados: {$reservas->count()}");

        return self::SUCCESS;
    }
}
