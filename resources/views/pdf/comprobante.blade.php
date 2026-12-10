@php
    use App\Enums\EstadoReserva;

    $dolares = fn ($monto) => '$ '.number_format((float) $monto, 2);
    $dias = fn ($n) => $n.($n == 1 ? ' día' : ' días');
    $estado = $reserva->estado;
    $cerrada = $estado === EstadoReserva::CERRADA;
    $cancelada = $estado === EstadoReserva::CANCELADA;
    $deuda = (float) $reserva->monto_deuda;
    $retiro = $reserva->fecha_inicio->format('d/m/Y');
    $devolucion = $reserva->fecha_fin->format('d/m/Y');

    // Mismos colores que las etiquetas de la web (public/css/app.css)
    [$tinta, $fondo] = match ($estado->color()) {
        'verde' => ['#047857', '#d1fae5'],
        'rojo' => ['#be123c', '#ffe4e6'],
        'amarillo' => ['#a16207', '#fef3c7'],
        'azul' => ['#1d4ed8', '#dbeafe'],
        'morado' => ['#6d28d9', '#ede9fe'],
        'naranja' => ['#c2410c', '#ffedd5'],
        default => ['#4b5563', '#eef0f4'],
    };

    $siguiente = match ($estado) {
        EstadoReserva::CONFIRMADA => "Recoge tus equipos en el almacén desde el {$retiro}. Devuélvelos hasta el {$devolucion} para no pagar multa.",
        EstadoReserva::EN_CURSO => "Devuelve los equipos hasta el {$devolucion}. Por cada día de atraso se cobra ".config('alquiler.factor_multa_retraso').' veces la tarifa diaria de cada equipo.',
        EstadoReserva::RETRASADA => "La fecha de devolución ya pasó ({$devolucion}). Devuelve los equipos cuanto antes: la multa aumenta cada día.",
        EstadoReserva::DEVUELTA => 'El almacén está revisando los equipos. Al terminar, se calcula cuánto del depósito se te devuelve.',
        default => null,
    };

    $empresa = $reserva->empresa;
    $marca = fn (string $archivo) => ($ruta = $empresa->archivoLogo($archivo)) ? 'data:image/svg+xml;base64,'.base64_encode((string) file_get_contents(public_path($ruta))) : null;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Comprobante {{ $reserva->codigo }}</title>
    {{-- dompdf no soporta flex ni grid: se maqueta con tablas --}}
    <style>
        @page { margin: 36px 42px 64px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1e1b3a; line-height: 1.4; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; }
        h2 { font-size: 12px; margin: 20px 0 7px; }
        .suave { color: #64618a; }
        .numero { text-align: right; white-space: nowrap; }

        .banda { margin: -36px -42px 0; padding: 24px 42px 22px; background: {{ $empresa->color }}; color: #fff; border-bottom: 5px solid {{ $empresa->logo ? '#ff4fa3' : $empresa->color }}; }
        .banda td { vertical-align: middle; }
        .logo { width: 40px; height: 40px; background: {{ $empresa->logo ? '#7d5cf0' : '#ffffff' }}; color: {{ $empresa->color }}; border-radius: 10px; text-align: center; }
        .logo img { width: 40px; height: 40px; }
        .nombre { width: 131px; height: 21px; }
        .tipo { font-size: 13px; font-weight: bold; }

        .resumen { margin-top: 18px; }
        .codigo { font-size: 17px; font-weight: bold; line-height: 1.3; }
        .estado { display: inline-block; margin-top: 5px; padding: 4px 12px 5px; border-radius: 10px; font-weight: bold; color: {{ $tinta }}; background: {{ $fondo }}; }

        .fichas { margin-top: 14px; border: 1px solid #dcd7f5; background: #faf9ff; }
        .fichas td { width: 25%; padding: 10px 12px 11px; border-right: 1px solid #dcd7f5; }
        .fichas td.ultima { border-right: 0; }
        .fichas strong { display: block; font-size: 13px; }

        .lista th { text-align: left; background: #f1eeff; padding: 6px 8px; font-size: 9px; }
        .lista th.numero { text-align: right; }
        .lista td { padding: 8px; border-bottom: 1px solid #e6e4f2; vertical-align: middle; }
        .lista tr { page-break-inside: avoid; }
        .lista .foto { width: 58px; padding-right: 2px; }
        .lista .foto img { width: 56px; border-radius: 5px; }

        .cuentas { margin-top: 18px; page-break-inside: avoid; }
        .cuentas .izquierda { width: 47%; padding-right: 22px; }
        .montos td { padding: 4px 10px; }
        .montos .total td { padding: 9px 10px 10px; font-weight: bold; font-size: 13px; color: #fff; background: {{ $empresa->color }}; }
        .montos .total.verde td { background: #047857; }
        .montos .total.rojo td { background: #be123c; }
        .montos .aire td { padding: 0; height: 6px; }
        .nota { padding: 10px 12px 11px; background: #f1eeff; border-left: 3px solid {{ $empresa->color }}; }
        .nota + .nota { margin-top: 8px; }
        .nota strong { display: block; margin-bottom: 2px; }
        .bloque { page-break-inside: avoid; }
        .pie { position: fixed; bottom: -40px; left: 0; right: 0; padding-top: 8px; border-top: 1px solid #e6e4f2; text-align: center; font-size: 8px; color: #64618a; }
    </style>
</head>
<body>
    <div class="pie">Documento interno de {{ $empresa->nombre }}. No reemplaza a la factura electrónica.<br>{{ $reserva->codigo }} · Emitido el {{ now()->format('d/m/Y H:i') }}</div>

    <div class="banda">
        <table>
            <tr>
                @if ($simbolo = $marca('simbolo-blanco.svg'))
                    <td style="width: 52px"><div class="logo"><img src="{{ $simbolo }}" alt=""></div></td>
                    <td><img class="nombre" src="{{ $marca('nombre-claro.svg') }}" alt="{{ $empresa->nombre }}"><br>{{ $empresa->lema }}</td>
                @else
                    <td style="width: 52px"><div class="logo"><div style="padding-top: 11px; font-size: 16px; line-height: 18px; font-weight: bold">{{ $empresa->iniciales() }}</div></div></td>
                    <td><strong style="font-size: 18px">{{ $empresa->nombre }}</strong><br>{{ $empresa->lema }}</td>
                @endif
                <td class="numero"><div class="tipo">{{ $cerrada ? 'Comprobante y liquidación' : 'Comprobante de reserva' }}</div>Emitido el {{ now()->format('d/m/Y H:i') }}</td>
            </tr>
        </table>
    </div>

    <table class="resumen">
        <tr>
            <td>
                <span class="suave">Código de reserva</span>
                <div class="codigo">{{ $reserva->codigo }}</div>
                <span class="estado">{{ $estado->etiqueta() }}</span>
            </td>
            <td class="numero">
                <span class="suave">Cliente</span><br>
                <strong style="font-size: 13px">{{ $reserva->cliente->name }}</strong><br>
                Cédula {{ $reserva->cliente->cedula }}<br>
                {{ $reserva->cliente->email }}
            </td>
        </tr>
    </table>

    <table class="fichas">
        <tr>
            <td><span class="suave">Retiro</span><strong>{{ $retiro }}</strong></td>
            <td><span class="suave">Devolución</span><strong>{{ $devolucion }}</strong></td>
            <td><span class="suave">Duración</span><strong>{{ $dias($reserva->dias) }}</strong></td>
            <td class="ultima"><span class="suave">Equipos</span><strong>{{ $reserva->items->count() }}</strong></td>
        </tr>
    </table>

    <h2>Equipos alquilados</h2>
    <table class="lista">
        <thead><tr><th colspan="2">Equipo</th><th class="numero">Por día</th><th class="numero">Días</th><th class="numero">Alquiler</th><th class="numero">Depósito</th></tr></thead>
        <tbody>
            @foreach ($reserva->items as $item)
                @php($foto = $item->equipo->imagenParaPdf())
                <tr>
                    @if ($foto)
                        <td class="foto"><img src="{{ $foto }}" alt=""></td>
                    @endif
                    <td @if (! $foto) colspan="2" @endif>
                        <strong>{{ $item->equipo->nombre }}</strong><br>
                        <span class="suave">Serie {{ $item->equipo->numero_serie }}</span>
                        @foreach ($item->inspeccion?->danos ?? [] as $dano)
                            <br><span style="color: #be123c">Daño: {{ $dano->descripcion }} ({{ $dolares($dano->costo) }})</span>
                        @endforeach
                    </td>
                    <td class="numero">{{ $dolares($item->tarifa_aplicada) }}</td>
                    <td class="numero">{{ $reserva->dias }}</td>
                    <td class="numero">{{ $dolares($item->subtotal) }}</td>
                    <td class="numero">{{ $dolares($item->deposito_aplicado) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="cuentas">
        <tr>
            <td class="izquierda">
                @if ($siguiente)
                    <div class="nota"><strong>Qué sigue</strong>{{ $siguiente }}</div>
                @endif
                @if (in_array($estado, [EstadoReserva::CONFIRMADA, EstadoReserva::EN_CURSO], true))
                    <div class="nota"><strong>Tu depósito es una garantía</strong>Se te devuelven los {{ $dolares($reserva->total_deposito) }} completos si entregas a tiempo y sin daños.</div>
                @elseif ($cancelada)
                    <div class="nota"><strong>Reserva cancelada</strong>Se canceló el {{ $reserva->cancelado_en?->format('d/m/Y H:i') }}.</div>
                @elseif ($cerrada)
                    <div class="nota"><strong>Cómo se calcula</strong>Del depósito se descuentan la multa por atraso y los daños. {{ $deuda > 0 ? 'Como no alcanzó, la diferencia queda como deuda.' : 'El resto se devuelve al cliente.' }}</div>
                @endif
            </td>
            <td>
                <table class="montos">
                    @if ((float) $reserva->descuento > 0)
                        <tr><td>Alquiler sin descuento</td><td class="numero">{{ $dolares($reserva->subtotal) }}</td></tr>
                        <tr><td>Descuento por {{ $dias($reserva->dias) }}</td><td class="numero">− {{ $dolares($reserva->descuento) }}</td></tr>
                    @endif
                    <tr><td>Alquiler</td><td class="numero">{{ $dolares($reserva->total_alquiler) }}</td></tr>
                    <tr><td>Depósito de garantía</td><td class="numero">{{ $dolares($reserva->total_deposito) }}</td></tr>
                    <tr class="aire"><td colspan="2"></td></tr>
                    <tr class="total"><td>Total pagado</td><td class="numero">{{ $dolares($reserva->totalAPagar()) }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    @if ($cerrada || $cancelada)
        <div class="bloque">
            <h2>{{ $cerrada ? 'Liquidación del depósito' : 'Devolución por cancelación' }}</h2>
            <table class="montos">
                @if ($cerrada)
                    <tr><td>Depósito de garantía</td><td class="numero">{{ $dolares($reserva->total_deposito) }}</td></tr>
                    <tr><td>Multa por atraso ({{ $dias($reserva->dias_atraso) }})</td><td class="numero">− {{ $dolares($reserva->multa_retraso) }}</td></tr>
                    <tr><td>Daños</td><td class="numero">− {{ $dolares($reserva->costo_danos) }}</td></tr>
                    <tr class="aire"><td colspan="2"></td></tr>
                @endif
                @if ($deuda > 0)
                    <tr class="total rojo"><td>Deuda generada</td><td class="numero">{{ $dolares($deuda) }}</td></tr>
                @else
                    <tr class="total verde"><td>Reembolso al cliente</td><td class="numero">{{ $dolares($reserva->monto_reembolso) }}</td></tr>
                @endif
            </table>
        </div>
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
                    <td class="numero">{{ $dolares($pago->monto) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
