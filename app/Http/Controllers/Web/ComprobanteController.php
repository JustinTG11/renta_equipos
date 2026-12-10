<?php

namespace App\Http\Controllers\Web;

use App\Enums\EstadoCorreo;
use App\Http\Controllers\Controller;
use App\Models\Comprobante;
use App\Services\ComprobanteService;
use App\Support\EmpresaActual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** RF-45 y RF-46: descargar, reenviar y verificar comprobantes simulados. */
class ComprobanteController extends Controller
{
    public function __construct(private readonly ComprobanteService $servicio) {}

    public function pdf(Comprobante $comprobante): Response
    {
        Gate::authorize('view', $comprobante->reserva);

        return response($this->servicio->pdf($comprobante), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$comprobante->archivo()}\"",
        ]);
    }

    public function enviar(Comprobante $comprobante): RedirectResponse
    {
        Gate::authorize('view', $comprobante->reserva);
        $estado = $this->servicio->enviar($comprobante);

        return redirect()->route('reservas.show', $comprobante->reserva)
            ->with($estado === EstadoCorreo::FALLIDO ? 'error' : 'ok', $this->servicio->mensaje($comprobante));
    }

    /** Página pública a la que lleva el código QR. No muestra el nombre ni el documento completo. */
    /** Dirección pública (sin empresa): la página se muestra con la marca de la empresa que emitió. */
    public function verificar(Comprobante $comprobante, EmpresaActual $actual): View
    {
        $actual->activar($comprobante->empresa);

        return view('verificar-comprobante', ['c' => $comprobante->load('referencia')]);
    }
}
