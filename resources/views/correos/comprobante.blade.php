@php($dolares = fn ($monto) => '$ '.number_format((float) $monto, 2))
<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
{{-- Los programas de correo no leen hojas de estilo externas: se maqueta con tablas y estilos en línea --}}
<body style="margin: 0; padding: 24px 12px; background: #f4f5fb; font-family: Arial, Helvetica, sans-serif; color: #1e1b3a;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 16px;">
    <tr>
        <td style="padding: 22px 28px; background: {{ $empresa->color }}; border-radius: 16px 16px 0 0; color: #ffffff; font-size: 22px; font-weight: bold;">
            @if ($logo = $empresa->archivoLogo('logo-correo.png'))
                <img src="{{ asset($logo) }}" width="242" height="40" alt="{{ $empresa->nombre }}" style="display: block; border: 0;">
            @else
                {{ $empresa->nombre }}
            @endif
        </td>
    </tr>
    <tr>
        <td style="padding: 28px; font-size: 15px; line-height: 1.55;">
            <p style="margin: 0 0 12px; font-size: 20px; font-weight: bold;">Hola, {{ \Illuminate\Support\Str::before($reserva->cliente->name, ' ') }}</p>
            <p style="margin: 0 0 20px;">
                @if ($c->esNota())
                    Cancelaste la reserva {{ $reserva->codigo }}. Te adjuntamos la {{ $nombre }} por el alquiler que te devolvemos.
                @else
                    Recibimos tu pago y la reserva {{ $reserva->codigo }} está confirmada. Te adjuntamos tu {{ $nombre }} en PDF.
                @endif
            </p>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size: 14px; background: #f7f5ff; border-radius: 12px;">
                @foreach (array_filter([
                    ucfirst($nombre) => $c->codigo(),
                    'Equipos' => $reserva->items->map(fn ($i) => $i->equipo->nombre)->join(', '),
                    'Retiro' => $c->esNota() ? null : $reserva->fecha_inicio->format('d/m/Y'),
                    'Devolución' => $c->esNota() ? null : $reserva->fecha_fin->format('d/m/Y'),
                    $c->esNota() ? 'Alquiler devuelto' : 'Alquiler (incluye IVA)' => $dolares($c->total),
                    $c->esNota() ? 'Depósito devuelto' : 'Depósito de garantía' => $dolares($reserva->total_deposito),
                ]) as $etiqueta => $valor)
                    <tr>
                        <td style="padding: 9px 16px; color: #64618a; vertical-align: top;">{{ $etiqueta }}</td>
                        <td style="padding: 9px 16px; text-align: right; font-weight: bold;">{{ $valor }}</td>
                    </tr>
                @endforeach
            </table>
            <p style="margin: 24px 0 0; text-align: center;">
                <a href="{{ $empresa->url('reservas.show', ['reserva' => $reserva]) }}" style="display: inline-block; padding: 12px 24px; border-radius: 10px; background: {{ $empresa->color }}; color: #ffffff; font-weight: bold; text-decoration: none;">Ver mi reserva</a>
            </p>
        </td>
    </tr>
    <tr>
        <td style="padding: 16px 28px 24px; border-top: 1px solid #e7e8f2; font-size: 12px; line-height: 1.5; color: #64618a;">
            Comprobante emitido en ambiente de pruebas, sin validez tributaria. Si no creaste una cuenta en {{ $empresa->nombre }}, ignora este correo.
        </td>
    </tr>
</table>
</body>
</html>
