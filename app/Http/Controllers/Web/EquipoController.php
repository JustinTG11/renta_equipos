<?php

namespace App\Http\Controllers\Web;

use App\Enums\EstadoEquipo;
use App\Http\Controllers\Controller;
use App\Models\Equipo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** RF-10: página pública de un equipo con su calendario de días ocupados. */
class EquipoController extends Controller
{
    private const MESES_MAXIMOS = 12;

    private const DIAS_SUGERIDOS = 3;

    public function show(Request $request, Equipo $equipo): View
    {
        abort_if($equipo->estado === EstadoEquipo::DADO_DE_BAJA, 404);

        $actual = today()->startOfMonth();
        $ultimo = $actual->copy()->addMonths(self::MESES_MAXIMOS - 1);
        $pedido = (string) $request->query('mes');
        $mes = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $pedido) ? Carbon::parse($pedido.'-01') : $actual->copy();
        $mes = $mes->lt($actual) ? $actual->copy() : ($mes->gt($ultimo) ? $ultimo->copy() : $mes);

        $rangos = $equipo->rangosOcupados();
        $sugerida = $this->primeraFechaLibre($rangos);

        return view('equipo', [
            'equipo' => $equipo->load('categoria'),
            'ocupadoHoy' => $this->ocupado(today(), $rangos),
            'sugerida' => $sugerida,
            'sugeridaFin' => $sugerida->copy()->addDays(self::DIAS_SUGERIDOS),
            'meses' => [$this->calendario($mes, $rangos), $this->calendario($mes->copy()->addMonth(), $rangos)],
            'anterior' => $mes->gt($actual) ? $mes->copy()->subMonth()->format('Y-m') : null,
            'siguiente' => $mes->lt($ultimo) ? $mes->copy()->addMonth()->format('Y-m') : null,
        ]);
    }

    /**
     * Semanas de lunes a domingo. Cada día: null (fuera del mes) o su número y estado.
     *
     * @return array{titulo: string, semanas: list<list<array{numero: int, estado: string, hoy: bool}|null>>}
     */
    private function calendario(Carbon $mes, Collection $rangos): array
    {
        $dias = array_fill(0, $mes->dayOfWeekIso - 1, null);

        for ($dia = $mes->copy(); $dia->month === $mes->month; $dia->addDay()) {
            $dias[] = [
                'numero' => $dia->day,
                'estado' => $dia->lt(today()) ? 'pasado' : ($this->ocupado($dia, $rangos) ? 'ocupado' : 'libre'),
                'hoy' => $dia->isToday(),
            ];
        }

        return [
            'titulo' => ucfirst($mes->locale('es')->translatedFormat('F Y')),
            'semanas' => array_map(fn ($semana) => array_pad($semana, 7, null), array_chunk($dias, 7)),
        ];
    }

    /** Primer día desde hoy con los días sugeridos libres; así el formulario no propone fechas ocupadas. */
    private function primeraFechaLibre(Collection $rangos): Carbon
    {
        $inicio = today();
        // Los rangos vienen ordenados por fecha de inicio.
        foreach ($rangos as $r) {
            if ($inicio->lt($r['hasta']) && $inicio->copy()->addDays(self::DIAS_SUGERIDOS)->gt($r['desde'])) {
                $inicio = Carbon::parse($r['hasta']);
            }
        }

        return $inicio;
    }

    /** El día de devolución queda libre: otro cliente puede recoger ese mismo día (RN-01). */
    private function ocupado(Carbon $dia, Collection $rangos): bool
    {
        return $rangos->contains(fn (array $r) => $dia->gte($r['desde']) && $dia->lt($r['hasta']));
    }
}
