<?php

namespace Database\Seeders;

use App\Enums\MetodoPago;
use App\Models\Equipo;
use App\Models\Reserva;
use App\Models\User;
use App\Services\ReservaService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Reservas de demostración en todos los estados del flujo.
 * Se crean con ReservaService "viajando en el tiempo" (Carbon::setTestNow),
 * así los montos, pagos e historial son exactamente los que generaría el sistema.
 */
class ReservasDemoSeeder extends Seeder
{
    private Carbon $hoy;

    public function run(ReservaService $servicio): void
    {
        $relojAnterior = Carbon::getTestNow(); // normalmente null (reloj real)
        $this->hoy = today();
        $juan = User::where('email', 'juan@renta.test')->firstOrFail();
        $maria = User::where('email', 'maria@renta.test')->firstOrFail();
        $empleado = User::where('email', 'empleado@renta.test')->firstOrFail();
        $equipo = fn (string $serie) => Equipo::where('numero_serie', $serie)->value('id');
        $pagada = function (User $cliente, array $series, int $inicio, int $fin, int $creadaHaceDias) use ($servicio, $equipo): Reserva {
            $this->irA($creadaHaceDias);
            $reserva = $servicio->crear($cliente, array_map($equipo, $series), $this->fecha($inicio), $this->fecha($fin));

            return $servicio->pagar($reserva, $cliente, MetodoPago::DEUNA, 'OP-'.random_int(100000, 999999));
        };

        // 1. CERRADA a tiempo y sin daños (María, guitarra + amplificador)
        $r = $pagada($maria, ['RE-1008', 'RE-1010'], -20, -17, 22);
        $this->irA(20, 9);
        $servicio->entregar($r, $empleado);
        $this->irA(17, 16);
        $servicio->devolver($r, $empleado);
        $servicio->inspeccionar($r, $empleado, $this->sinDanos($r));

        // 2. CERRADA con 2 días de atraso y daño leve: el "ejemplo de Juan" (reembolso $ 60)
        $r = $pagada($juan, ['RE-1001'], -10, -7, 12);
        $this->irA(10, 9);
        $servicio->entregar($r, $empleado);
        $this->irA(5, 17);
        $servicio->devolver($r, $empleado);
        $servicio->inspeccionar($r, $empleado, [[
            'reserva_item_id' => $r->items()->value('id'),
            'observaciones' => 'Devuelta dos días tarde',
            'danos' => [['descripcion' => 'Rayón superficial en el lente', 'severidad' => 'LEVE']],
        ]]);

        // 3. RETRASADA: María no devolvió el drone
        $r = $pagada($maria, ['RE-1004'], -5, -2, 6);
        $this->irA(5, 10);
        $servicio->entregar($r, $empleado);

        // 4. EN CURSO: Juan tiene el taladro
        $r = $pagada($juan, ['RE-1005'], -1, 2, 3);
        $this->irA(1, 10);
        $servicio->entregar($r, $empleado);

        // 5. DEVUELTA, falta la inspección (para mostrarla en vivo)
        $r = $pagada($juan, ['RE-1011'], -4, -1, 5);
        $this->irA(4, 9);
        $servicio->entregar($r, $empleado);
        $this->irA(1, 18);
        $servicio->devolver($r, $empleado);

        // 6. CONFIRMADA: se entrega hoy (para mostrar la entrega en vivo)
        $pagada($maria, ['RE-1002'], 0, 3, 2);

        // 7. CANCELADA con más de 48 h: reembolso completo
        $r = $pagada($juan, ['RE-1012'], 5, 7, 1);
        $servicio->cancelar($r, $juan, 'Cambio de planes');

        // Vuelve al presente y deja que el sistema marque los retrasos (como lo haría el scheduler)
        Carbon::setTestNow($relojAnterior);
        $servicio->marcarRetrasadas();
    }

    /** Mueve el reloj a "hace N días", a la hora indicada. */
    private function irA(int $haceDias, int $hora = 10): void
    {
        Carbon::setTestNow($this->hoy->copy()->subDays($haceDias)->setTime($hora, random_int(0, 59)));
    }

    private function fecha(int $diasDesdeHoy): string
    {
        return $this->hoy->copy()->addDays($diasDesdeHoy)->toDateString();
    }

    private function sinDanos(Reserva $reserva): array
    {
        return $reserva->items()->pluck('id')->map(fn ($id) => ['reserva_item_id' => $id, 'observaciones' => 'Todo en orden'])->all();
    }
}
