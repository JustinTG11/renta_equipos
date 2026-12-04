<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReservaResource;
use App\Models\Reserva;
use App\Services\ReporteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Módulo 7: reportes (RF-33 a RF-35). */
class ReporteController extends Controller
{
    public function __construct(private readonly ReporteService $reportes) {}

    /** RF-33: GET /reportes/ingresos?desde=&hasta= */
    public function ingresos(Request $request): JsonResponse
    {
        $filtros = $request->validate([
            'desde' => ['required', 'date_format:Y-m-d'],
            'hasta' => ['required', 'date_format:Y-m-d', 'after_or_equal:desde'],
        ]);

        return response()->json($this->reportes->ingresos($filtros['desde'], $filtros['hasta']));
    }

    /** RF-34 */
    public function equiposMasAlquilados(Request $request): JsonResponse
    {
        $limite = (int) ($request->validate(['limite' => ['nullable', 'integer', 'min:1', 'max:50']])['limite'] ?? 10);

        return response()->json(['data' => $this->reportes->equiposMasAlquilados($limite)]);
    }

    /** RF-35 */
    public function retrasadas(): JsonResponse
    {
        return response()->json([
            'data' => $this->reportes->retrasadas()->map(fn (Reserva $r) => [
                ...(new ReservaResource($r))->resolve(),
                'dias_de_atraso_actual' => (int) $r->fecha_fin->diffInDays(today()),
            ]),
        ]);
    }
}
