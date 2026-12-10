@php
    $n = fn ($monto) => number_format((float) $monto, 2);
    $emisor = $empresa->emisor(); // RF-49: los datos de la empresa que emite
    $color = $empresa->color;
    $iva = (int) round(config('alquiler.iva') * 100);
    $metodo = $reserva->pagos->firstWhere('metodo', '!=', null)?->metodo;
    // El símbolo va en JPG porque dompdf no dibuja degradados en SVG
    $marca = fn (string $archivo, string $tipo) => ($ruta = $empresa->archivoLogo($archivo)) ? "data:image/{$tipo};base64,".base64_encode((string) file_get_contents(public_path($ruta))) : null;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $c->tipo->etiqueta() }} {{ $c->codigo() }}</title>
    {{-- Formato RIDE del SRI. dompdf no soporta flex ni grid: se maqueta con tablas --}}
    <style>
        @page { margin: 40px 42px 74px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #1e1b3a; line-height: 1.4; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; }
        .suave { color: #64618a; }
        .numero { text-align: right; white-space: nowrap; }
        .franja { position: fixed; top: -40px; left: -42px; right: -42px; height: 9px; background: {{ $color }}; }
        .franja div { width: 150px; height: 9px; margin-left: auto; background: {{ $empresa->logo ? '#ff4fa3' : $color }}; }
        .rotulo { font-size: 7.5px; font-weight: bold; color: {{ $color }}; text-transform: uppercase; letter-spacing: .6px; }

        .simbolo { width: 50px; height: 50px; }
        .nombre { width: 187px; height: 30px; margin-top: 3px; }
        .iniciales { width: 50px; height: 50px; text-align: center; background: {{ $color }}; color: #fff; border-radius: 12px; }
        .iniciales div { padding-top: 13px; font-size: 20px; line-height: 24px; font-weight: bold; }
        .nombre-texto { font-size: 20px; font-weight: bold; color: #1e1b3a; }
        .emisor { margin-top: 20px; }
        .emisor td { padding: 3px 0; }
        .emisor .etiqueta { width: 92px; color: #64618a; }

        .autorizacion { border: 1px solid #cfc8f3; border-radius: 10px; }
        .autorizacion .titulo { padding: 10px 16px 11px; background: {{ $color }}; color: #fff; border-radius: 9px 9px 0 0; }
        .autorizacion .titulo td { vertical-align: middle; }
        .autorizacion .tipo { font-size: 14px; font-weight: bold; }
        .autorizacion .codigo { font-size: 12px; font-weight: bold; }
        .autorizacion .cuerpo { padding: 9px 16px 12px; }
        .autorizacion .cuerpo td { padding: 2px 0; }
        .clave { font-size: 7.8px; }
        .barras { width: 318px; height: 38px; margin-top: 8px; }

        .receptor { margin-top: 16px; padding: 11px 16px 12px; background: #f7f5ff; border-radius: 10px; }
        .receptor td { padding: 5px 12px 0 0; }
        .receptor strong { font-size: 10.5px; }

        .lista { margin-top: 16px; }
        .lista th { text-align: left; padding: 7px 8px; font-size: 8px; color: {{ $color }}; border-bottom: 2px solid {{ $color }}; }
        .lista th.numero { text-align: right; }
        .lista td { padding: 9px 8px; border-bottom: 1px solid #e6e2f8; }
        .lista tr { page-break-inside: avoid; }

        .cierre { margin-top: 16px; page-break-inside: avoid; }
        .bloque { padding: 11px 14px 12px; border: 1px solid #dcd7f5; border-radius: 10px; }
        .bloque td { padding: 3px 0; }
        .bloque .etiqueta { width: 62px; color: #64618a; }
        .pago { margin-top: 10px; }
        .qr { width: 96px; height: 96px; }
        .montos td { padding: 5px 12px; border-bottom: 1px solid #e6e2f8; }
        .total { margin-top: 8px; padding: 10px 12px 11px; background: {{ $color }}; color: #fff; border-radius: 10px; }
        .total td { vertical-align: middle; font-weight: bold; font-size: 10.5px; }
        .total .numero { font-size: 17px; }

        .completo { margin-top: 18px; padding: 12px 16px 13px; background: #f7f5ff; border-radius: 10px; page-break-inside: avoid; }
        .completo table { margin-top: 5px; }
        .completo td { vertical-align: middle; }
        .completo strong { display: block; font-size: 13px; }
        .completo .signo { width: 34px; font-size: 15px; color: #8d7be0; }
        .completo p { margin: 8px 0 0; }

        .gracias { margin-top: 20px; text-align: center; font-size: 11px; font-weight: bold; color: {{ $color }}; }
        .pie { position: fixed; bottom: -50px; left: 0; right: 0; padding-top: 9px; border-top: 1px solid #e6e2f8; font-size: 7.8px; color: #64618a; }
    </style>
</head>
<body>
    <div class="franja"><div></div></div>
    <div class="pie">
        <table>
            <tr>
                <td><strong>{{ $emisor['nombre'] }}</strong> · {{ preg_replace('#^https?://#', '', $empresa->url()) }}<br>Emitido en ambiente de pruebas, sin validez tributaria.</td>
                <td class="numero">{{ $c->tipo->etiqueta() }} {{ $c->codigo() }}<br>Reserva {{ $reserva->codigo }}</td>
            </tr>
        </table>
    </div>

    <table>
        <tr>
            <td style="padding-right: 18px">
                <table>
                    <tr>
                        @if ($simbolo = $marca('simbolo.jpg', 'jpeg'))
                            <td style="width: 61px"><img class="simbolo" src="{{ $simbolo }}" alt=""></td>
                            <td><img class="nombre" src="{{ $marca('nombre.svg', 'svg+xml') }}" alt="{{ $emisor['nombre'] }}"><br><span class="suave">{{ $emisor['lema'] }}</span></td>
                        @else
                            {{-- Empresa sin logo: sus iniciales en un cuadro de su color --}}
                            <td style="width: 61px"><div class="iniciales"><div>{{ $empresa->iniciales() }}</div></div></td>
                            <td><span class="nombre-texto">{{ $emisor['nombre'] }}</span><br><span class="suave">{{ $emisor['lema'] }}</span></td>
                        @endif
                    </tr>
                </table>
                <table class="emisor">
                    <tr><td class="etiqueta">Razón social</td><td><strong>{{ $emisor['nombre'] }}</strong></td></tr>
                    <tr><td class="etiqueta">RUC</td><td><strong>{{ $emisor['ruc'] }}</strong></td></tr>
                    <tr><td class="etiqueta">Dirección matriz</td><td>{{ $emisor['direccion'] }}</td></tr>
                    <tr><td class="etiqueta">Obligado a llevar contabilidad</td><td>NO</td></tr>
                </table>
            </td>
            <td style="width: 352px">
                <div class="autorizacion">
                    <div class="titulo">
                        <table><tr><td class="tipo">{{ mb_strtoupper($c->tipo->etiqueta()) }}</td><td class="numero codigo">No. {{ $c->codigo() }}</td></tr></table>
                    </div>
                    <div class="cuerpo">
                        <span class="suave">Número de autorización</span><br><span class="clave">{{ $c->clave_acceso }}</span>
                        <table style="margin-top: 5px">
                            <tr><td class="suave">Fecha y hora de autorización</td><td class="numero">{{ $c->emitido_en->format('d/m/Y H:i:s') }}</td></tr>
                            <tr><td class="suave">Ambiente</td><td class="numero">PRUEBAS</td></tr>
                            <tr><td class="suave">Emisión</td><td class="numero">NORMAL</td></tr>
                        </table>
                        <div class="suave" style="margin-top: 5px">Clave de acceso</div>
                        <img class="barras" style="margin-top: 3px" src="{{ $barras }}" alt="">
                        <div class="clave" style="text-align: center">{{ $c->clave_acceso }}</div>
                    </div>
                </div>
            </td>
        </tr>
    </table>

    <div class="receptor">
        <span class="rotulo">Datos del cliente</span>
        <table>
            <tr>
                <td style="width: 50%"><span class="suave">Razón social / Nombres y apellidos</span><br><strong>{{ $c->receptor_nombre }}</strong></td>
                <td><span class="suave">Identificación ({{ $c->tipoDocumento() }})</span><br><strong>{{ $c->receptor_documento }}</strong></td>
                <td><span class="suave">Fecha de emisión</span><br><strong>{{ $c->emitido_en->format('d/m/Y') }}</strong></td>
            </tr>
            @if ($c->esNota())
                <tr>
                    <td><span class="suave">Comprobante que se modifica</span><br>Factura {{ $c->referencia->codigo() }} del {{ $c->referencia->emitido_en->format('d/m/Y') }}</td>
                    <td colspan="2"><span class="suave">Razón de modificación</span><br>Cancelación de la reserva</td>
                </tr>
            @endif
        </table>
    </div>

    <table class="lista">
        <thead><tr><th>Cód. principal</th><th>Descripción</th><th class="numero">Cant.</th><th class="numero">Precio unitario</th><th class="numero">Descuento</th><th class="numero">Precio total</th></tr></thead>
        <tbody>
            @foreach ($lineas as $l)
                <tr>
                    <td class="suave" style="white-space: nowrap">{{ $l['codigo'] }}</td>
                    <td><strong>{{ $l['descripcion'] }}</strong><br><span class="suave">{{ $l['detalle'] }}</span></td>
                    <td class="numero">{{ $l['cantidad'] }}</td>
                    <td class="numero">{{ number_format($l['unitario'], 4) }}</td>
                    <td class="numero">{{ $n($l['descuento']) }}</td>
                    <td class="numero"><strong>{{ $n($l['total']) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="cierre">
        <tr>
            <td style="padding-right: 18px">
                <div class="bloque">
                    <table>
                        <tr>
                            <td>
                                <span class="rotulo">Información adicional</span>
                                <table style="margin-top: 4px">
                                    <tr><td class="etiqueta">Reserva</td><td>{{ $reserva->codigo }}</td></tr>
                                    <tr><td class="etiqueta">Correo</td><td>{{ $reserva->cliente->email }}</td></tr>
                                    @if ($reserva->cliente->telefono)<tr><td class="etiqueta">Teléfono</td><td>{{ $reserva->cliente->telefono }}</td></tr>@endif
                                    <tr><td class="etiqueta">Verificar</td><td>Escanea el código QR para comparar los datos.</td></tr>
                                </table>
                            </td>
                            <td style="width: 98px"><img class="qr" src="{{ $qr }}" alt=""></td>
                        </tr>
                    </table>
                </div>
                @if (! $c->esNota() && $metodo)
                    <div class="bloque pago">
                        <table><tr><td><span class="rotulo">Forma de pago</span><br>{{ $metodo->formaPagoSri() }}</td><td class="numero"><span class="rotulo">Valor</span><br>{{ $n($c->total) }}</td></tr></table>
                    </div>
                @endif
            </td>
            <td style="width: 240px">
                <table class="montos">
                    <tr><td>Subtotal {{ $iva }} %</td><td class="numero">{{ $n($c->subtotal) }}</td></tr>
                    <tr><td>Subtotal 0 %</td><td class="numero">0.00</td></tr>
                    <tr><td>Subtotal sin impuestos</td><td class="numero">{{ $n($c->subtotal) }}</td></tr>
                    <tr><td>Total descuento</td><td class="numero">{{ $n(array_sum(array_column($lineas, 'descuento'))) }}</td></tr>
                    <tr><td>IVA {{ $iva }} %</td><td class="numero">{{ $n($c->iva) }}</td></tr>
                    @unless ($c->esNota())<tr><td>Propina</td><td class="numero">0.00</td></tr>@endunless
                </table>
                <div class="total"><table><tr><td>VALOR TOTAL</td><td class="numero">$ {{ $n($c->total) }}</td></tr></table></div>
            </td>
        </tr>
    </table>

    {{-- El cliente paga más de lo que dice la factura: aquí se explica la diferencia --}}
    <div class="completo">
        <span class="rotulo">{{ $c->esNota() ? 'Lo que te devolvemos' : 'Lo que pagaste en total' }}</span>
        <table>
            <tr>
                <td><span class="suave">{{ $c->esNota() ? 'Alquiler (esta nota)' : 'Alquiler (esta factura)' }}</span><strong>$ {{ $n($c->total) }}</strong></td>
                <td class="signo">+</td>
                <td><span class="suave">Depósito de garantía</span><strong>$ {{ $n($reserva->total_deposito) }}</strong></td>
                <td class="signo">=</td>
                <td><span class="suave">{{ $c->esNota() ? 'Total devuelto' : 'Total pagado' }}</span><strong style="color: {{ $color }}">$ {{ $n((float) $c->total + (float) $reserva->total_deposito) }}</strong></td>
            </tr>
        </table>
        <p class="suave">{{ $c->esNota() ? 'El depósito no aparece en la nota de crédito porque nunca se facturó.' : 'El depósito no se factura porque no es una venta: se te devuelve si entregas a tiempo y sin daños.' }}</p>
    </div>

    @unless ($c->esNota())<div class="gracias">¡Gracias por alquilar con {{ $emisor['nombre'] }}!</div>@endunless
</body>
</html>
