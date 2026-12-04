@php
    $n = fn ($monto) => number_format((float) $monto, 2);
    $emisor = config('alquiler.emisor');
    $iva = (int) round(config('alquiler.iva') * 100);
    $metodo = $reserva->pagos->firstWhere('metodo', '!=', null)?->metodo;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $c->tipo->etiqueta() }} {{ $c->codigo() }} (simulación)</title>
    {{-- Formato RIDE del SRI. dompdf no soporta flex ni grid: se maqueta con tablas --}}
    <style>
        @page { margin: 36px 42px 70px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5px; color: #1e1b3a; line-height: 1.4; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; }
        .suave { color: #64618a; }
        .numero { text-align: right; white-space: nowrap; }
        .marca-agua { position: fixed; top: 360px; left: -20px; right: -20px; text-align: center; font-size: 76px; font-weight: bold; color: #be123c; opacity: .09; transform: rotate(-32deg); }
        .simulado { margin: -36px -42px 20px; padding: 8px 42px 9px; background: #be123c; color: #fff; text-align: center; font-weight: bold; }
        .caja { padding: 14px 16px; border: 1px solid #b9b2e6; border-radius: 8px; }
        .marca { font-size: 25px; font-weight: bold; color: #5b35e0; line-height: 1.2; }
        .emisor { margin-top: 18px; }
        .emisor td { padding: 5px 0; }
        .tipo { font-size: 16px; font-weight: bold; color: #5b35e0; }
        .dato { margin-top: 7px; }
        .clave { font-size: 8px; }
        .barras { width: 318px; height: 40px; margin-top: 5px; }
        .receptor { margin-top: 12px; }
        .receptor td { padding: 3px 0; }
        .receptor .etiqueta { width: 200px; color: #64618a; }
        .lista { margin-top: 12px; }
        .lista th { text-align: left; background: #5b35e0; color: #fff; padding: 7px 8px; font-size: 8.5px; }
        .lista th.numero { text-align: right; }
        .lista td { padding: 7px 8px; border: 1px solid #dcd7f5; }
        .lista tr { page-break-inside: avoid; }
        .cierre { margin-top: 12px; page-break-inside: avoid; }
        .adicional td { padding: 3px 0; }
        .adicional .etiqueta { width: 76px; color: #64618a; }
        .pago { margin-top: 10px; }
        .pago th { text-align: left; padding: 5px 8px; background: #f1eeff; font-size: 8.5px; }
        .pago td, .pago th { border: 1px solid #dcd7f5; }
        .pago td { padding: 6px 8px; }
        .pago th.numero { text-align: right; }
        .montos td { padding: 5px 9px; border: 1px solid #dcd7f5; }
        .montos .total td { padding: 8px 9px 9px; font-weight: bold; font-size: 12px; color: #fff; background: #5b35e0; border-color: #5b35e0; }
        .nota { margin-top: 12px; padding: 9px 12px 10px; background: #f1eeff; border-left: 3px solid #5b35e0; page-break-inside: avoid; }
        .qr { width: 100px; }
        .pie { position: fixed; bottom: -46px; left: 0; right: 0; padding-top: 8px; border-top: 1px solid #e6e4f2; text-align: center; font-size: 8px; color: #64618a; }
    </style>
</head>
<body>
    <div class="marca-agua">SIMULACIÓN</div>
    <div class="pie">Comprobante simulado con fines académicos. No se firmó ni se envió al SRI y no tiene valor tributario.<br>{{ $c->tipo->etiqueta() }} {{ $c->codigo() }} · Reserva {{ $reserva->codigo }}</div>

    <div class="simulado">SIMULACIÓN ACADÉMICA · SIN VALOR TRIBUTARIO</div>

    <table>
        <tr>
            <td style="width: 318px; padding-right: 12px">
                <div style="padding: 22px 0 22px 2px">
                    <div class="marca">{{ $emisor['nombre'] }}</div>
                    Alquiler de equipos por días
                </div>
                <div class="caja">
                    <strong>{{ $emisor['nombre'] }}</strong>
                    <div class="dato"><span class="suave">Dirección matriz:</span><br>{{ $emisor['direccion'] }}</div>
                    <div class="dato"><span class="suave">Obligado a llevar contabilidad:</span> NO</div>
                </div>
            </td>
            <td>
                <div class="caja">
                    <strong>RUC:</strong> {{ $emisor['ruc'] }} <span class="suave">(ficticio)</span>
                    <div class="tipo">{{ mb_strtoupper($c->tipo->etiqueta()) }}</div>
                    <strong>No. {{ $c->codigo() }}</strong>
                    <div class="dato"><span class="suave">Número de autorización (simulado):</span><br><span class="clave">{{ $c->clave_acceso }}</span></div>
                    <div class="dato"><span class="suave">Fecha y hora de autorización:</span> {{ $c->emitido_en->format('d/m/Y H:i:s') }}</div>
                    <div class="dato"><span class="suave">Ambiente:</span> PRUEBAS &nbsp;&nbsp; <span class="suave">Emisión:</span> NORMAL</div>
                    <div class="dato"><span class="suave">Clave de acceso:</span></div>
                    <img class="barras" src="{{ $barras }}" alt="">
                    <div class="clave" style="text-align: center">{{ $c->clave_acceso }}</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="caja receptor">
        <table>
            <tr><td class="etiqueta">Razón social / Nombres y apellidos</td><td><strong>{{ $c->receptor_nombre }}</strong></td></tr>
            <tr><td class="etiqueta">Identificación ({{ $c->tipoDocumento() }})</td><td>{{ $c->receptor_documento }}</td></tr>
            <tr><td class="etiqueta">Fecha de emisión</td><td>{{ $c->emitido_en->format('d/m/Y') }}</td></tr>
            @if ($c->esNota())
                <tr><td class="etiqueta">Comprobante que se modifica</td><td>Factura {{ $c->referencia->codigo() }} del {{ $c->referencia->emitido_en->format('d/m/Y') }}</td></tr>
                <tr><td class="etiqueta">Razón de modificación</td><td>Cancelación de la reserva</td></tr>
            @endif
        </table>
    </div>

    <table class="lista">
        <thead><tr><th>Cód. principal</th><th class="numero">Cant.</th><th>Descripción</th><th class="numero">Precio unitario</th><th class="numero">Descuento</th><th class="numero">Precio total</th></tr></thead>
        <tbody>
            @foreach ($lineas as $l)
                <tr>
                    <td style="white-space: nowrap">{{ $l['codigo'] }}</td>
                    <td class="numero">{{ $l['cantidad'] }}</td>
                    <td><strong>{{ $l['descripcion'] }}</strong><br><span class="suave">{{ $l['detalle'] }}</span></td>
                    <td class="numero">{{ number_format($l['unitario'], 4) }}</td>
                    <td class="numero">{{ $n($l['descuento']) }}</td>
                    <td class="numero">{{ $n($l['total']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="cierre">
        <tr>
            <td style="padding-right: 14px">
                <div class="caja">
                    <strong>Información adicional</strong>
                    <table class="adicional" style="margin-top: 5px">
                        <tr>
                            <td>
                                <table>
                                    <tr><td class="etiqueta">Reserva</td><td>{{ $reserva->codigo }}</td></tr>
                                    <tr><td class="etiqueta">Correo</td><td>{{ $reserva->cliente->email }}</td></tr>
                                    @if ($reserva->cliente->telefono)<tr><td class="etiqueta">Teléfono</td><td>{{ $reserva->cliente->telefono }}</td></tr>@endif
                                    <tr><td class="etiqueta">Verificar</td><td>Escanea el código QR para comparar los datos.</td></tr>
                                </table>
                            </td>
                            <td style="width: 100px"><img class="qr" src="{{ $qr }}" alt=""></td>
                        </tr>
                    </table>
                </div>
                @if (! $c->esNota() && $metodo)
                    <table class="pago">
                        <tr><th>Forma de pago</th><th class="numero">Valor</th></tr>
                        <tr><td>{{ $metodo->formaPagoSri() }}</td><td class="numero">{{ $n($c->total) }}</td></tr>
                    </table>
                @endif
            </td>
            <td style="width: 250px">
                <table class="montos">
                    <tr><td>Subtotal {{ $iva }} %</td><td class="numero">{{ $n($c->subtotal) }}</td></tr>
                    <tr><td>Subtotal 0 %</td><td class="numero">0.00</td></tr>
                    <tr><td>Subtotal sin impuestos</td><td class="numero">{{ $n($c->subtotal) }}</td></tr>
                    <tr><td>Total descuento</td><td class="numero">{{ $n(array_sum(array_column($lineas, 'descuento'))) }}</td></tr>
                    <tr><td>IVA {{ $iva }} %</td><td class="numero">{{ $n($c->iva) }}</td></tr>
                    @unless ($c->esNota())<tr><td>Propina</td><td class="numero">0.00</td></tr>@endunless
                    <tr class="total"><td>Valor total (USD)</td><td class="numero">$ {{ $n($c->total) }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="nota">
        @if ($c->esNota())
            El depósito de garantía de $ {{ $n($reserva->total_deposito) }} también se devuelve. No aparece en el total porque nunca se facturó.
        @else
            Además pagaste un <strong>depósito de garantía de $ {{ $n($reserva->total_deposito) }}</strong>. No se factura porque no es una venta: se te devuelve si entregas a tiempo y sin daños.
        @endif
    </div>
</body>
</html>
