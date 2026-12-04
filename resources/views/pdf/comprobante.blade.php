@php
    $soles = fn ($monto) => 'S/ '.number_format((float) $monto, 2);
    $estado = $reserva->estado->value;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Comprobante {{ $reserva->codigo }}</title>
    {{-- dompdf no soporta flex ni grid: se maqueta con tablas --}}
    <style>
        @page { margin: 36px 42px 60px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10.5px; color: #1e1b3a; line-height: 1.4; }
        table { width: 100%; border-collapse: collapse; }
        h2 { font-size: 12px; margin: 20px 0 6px; color: #5b3fd6; }
        .suave { color: #64618a; }
        .numero { text-align: right; white-space: nowrap; }
        .encabezado { border-bottom: 2px solid #6d4aff; }
        .encabezado td { padding-bottom: 12px; vertical-align: top; }
        .marca { font-size: 19px; font-weight: bold; color: #6d4aff; }
        .codigo { font-size: 13px; font-weight: bold; }
        .datos { margin-top: 14px; }
        .datos td { width: 50%; vertical-align: top; padding: 0 12px 0 0; }
        .lista th { text-align: left; background: #f1eeff; padding: 6px 8px; font-size: 9.5px; }
        .lista th.numero { text-align: right; }
        .lista td { padding: 6px 8px; border-bottom: 1px solid #e6e4f2; vertical-align: top; }
        .lista tr { page-break-inside: avoid; }
        .montos { width: 55%; margin-left: 45%; page-break-inside: avoid; }
        .montos td { padding: 4px 8px; }
        .montos .total td { border-top: 1px solid #6d4aff; font-weight: bold; font-size: 12px; padding-top: 7px; }
        .pie { position: fixed; bottom: -36px; left: 0; right: 0; text-align: center; font-size: 8.5px; color: #64618a; }
    </style>
</head>
<body>
    <div class="pie">Documento interno de RentaEquipos. No reemplaza a una boleta o factura electrónica.</div>

    <table class="encabezado">
        <tr>
            <td><div class="marca">RentaEquipos</div><span class="suave">Alquiler de equipos</span></td>
            <td class="numero">
                <div class="codigo">{{ $estado === 'CERRADA' ? 'Comprobante y liquidación' : 'Comprobante de reserva' }}</div>
                {{ $reserva->codigo }}<br>
                <span class="suave">Emitido el {{ now()->format('d/m/Y H:i') }}</span>
            </td>
        </tr>
    </table>

    <table class="datos">
        <tr>
            <td>
                <strong>Cliente</strong><br>
                {{ $reserva->cliente->name }}<br>
                DNI {{ $reserva->cliente->dni }}<br>
                {{ $reserva->cliente->email }}
            </td>
            <td>
                <strong>Alquiler</strong><br>
                Estado: {{ $reserva->estado->etiqueta() }}<br>
                Recojo: {{ $reserva->fecha_inicio->format('d/m/Y') }}<br>
                Devolución: {{ $reserva->fecha_fin->format('d/m/Y') }} ({{ $reserva->dias }} día/s)
            </td>
        </tr>
    </table>

    <h2>Equipos</h2>
    <table class="lista">
        <thead><tr><th>Equipo</th><th>Serie</th><th class="numero">Tarifa diaria</th><th class="numero">Depósito</th><th class="numero">Subtotal</th></tr></thead>
        <tbody>
            @foreach ($reserva->items as $item)
                <tr>
                    <td>
                        {{ $item->equipo->nombre }}
                        @foreach ($item->inspeccion?->danos ?? [] as $dano)
                            <br><span class="suave">Daño: {{ $dano->descripcion }} ({{ $soles($dano->costo) }})</span>
                        @endforeach
                    </td>
                    <td>{{ $item->equipo->numero_serie }}</td>
                    <td class="numero">{{ $soles($item->tarifa_aplicada) }}</td>
                    <td class="numero">{{ $soles($item->deposito_aplicado) }}</td>
                    <td class="numero">{{ $soles($item->subtotal) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="montos" style="margin-top: 10px">
        <tr><td>Subtotal</td><td class="numero">{{ $soles($reserva->subtotal) }}</td></tr>
        @if ((float) $reserva->descuento > 0)
            <tr><td>Descuento</td><td class="numero">− {{ $soles($reserva->descuento) }}</td></tr>
        @endif
        <tr><td>Alquiler</td><td class="numero">{{ $soles($reserva->total_alquiler) }}</td></tr>
        <tr><td>Depósito de garantía</td><td class="numero">{{ $soles($reserva->total_deposito) }}</td></tr>
        <tr class="total"><td>Total pagado</td><td class="numero">{{ $soles($reserva->totalAPagar()) }}</td></tr>
    </table>

    @if ($estado === 'CERRADA')
        <h2>Liquidación del depósito</h2>
        <table class="montos">
            <tr><td>Depósito</td><td class="numero">{{ $soles($reserva->total_deposito) }}</td></tr>
            <tr><td>Multa ({{ $reserva->dias_atraso }} día/s de atraso)</td><td class="numero">− {{ $soles($reserva->multa_retraso) }}</td></tr>
            <tr><td>Daños</td><td class="numero">− {{ $soles($reserva->costo_danos) }}</td></tr>
            @if ((float) $reserva->monto_deuda > 0)
                <tr class="total"><td>Deuda generada</td><td class="numero">{{ $soles($reserva->monto_deuda) }}</td></tr>
            @else
                <tr class="total"><td>Reembolso al cliente</td><td class="numero">{{ $soles($reserva->monto_reembolso) }}</td></tr>
            @endif
        </table>
    @elseif ($estado === 'CANCELADA')
        <h2>Cancelación</h2>
        <table class="montos">
            <tr class="total"><td>Reembolso al cliente</td><td class="numero">{{ $soles($reserva->monto_reembolso) }}</td></tr>
        </table>
    @endif

    <h2>Movimientos de dinero</h2>
    <table class="lista">
        <thead><tr><th>Fecha</th><th>Tipo</th><th>Método / detalle</th><th class="numero">Monto</th></tr></thead>
        <tbody>
            @foreach ($reserva->pagos->sortBy('id') as $pago)
                <tr>
                    <td>{{ $pago->created_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $pago->tipo->etiqueta() }}</td>
                    <td>{{ collect([$pago->metodo ? ucfirst(strtolower($pago->metodo->value)) : null, $pago->referencia])->filter()->join(' · ') }}</td>
                    <td class="numero">{{ $soles($pago->monto) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
