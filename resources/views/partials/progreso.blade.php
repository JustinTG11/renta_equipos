{{-- Línea de progreso de una reserva. Variable: $reserva --}}
@php
    $pasos = [
        ['PENDIENTE_PAGO', 'Pendiente', 'tarjeta'],
        ['CONFIRMADA', 'Confirmada', 'check'],
        ['EN_CURSO', 'En curso', 'camion'],
        ['DEVUELTA', 'Devuelta', 'devolver'],
        ['CERRADA', 'Cerrada', 'escudo'],
    ];
    $actual = $reserva->estado->value;
    $retrasada = $actual === 'RETRASADA';
    $posicion = array_search($retrasada ? 'EN_CURSO' : $actual, array_column($pasos, 0), true);
@endphp

@if ($posicion === false)
    {{-- Cancelada o expirada: el flujo se cortó --}}
    <div class="tarjeta progreso-final">
        <span class="chip-icono {{ $actual === 'CANCELADA' ? 'rojo' : 'amarillo' }}"><x-icono :nombre="$actual === 'CANCELADA' ? 'x' : 'reloj'" tam="22" /></span>
        <div>
            <strong>Reserva {{ strtolower($reserva->estado->etiqueta()) }}</strong><br>
            <small>{{ $actual === 'CANCELADA' ? 'El cliente o el administrador la canceló; se aplicó la política de reembolso.' : 'No se pagó a tiempo y los equipos se liberaron automáticamente.' }}</small>
        </div>
    </div>
@else
    <div class="tarjeta sin-padding">
        <ol class="progreso" style="list-style: none; margin: 0">
            @foreach ($pasos as $i => [$valor, $texto, $icono])
                @php($esActual = $i === $posicion && $actual !== 'CERRADA')
                <li @class([
                    'paso-estado',
                    'hecho' => $i < $posicion || ($i === $posicion && $actual === 'CERRADA'),
                    'actual' => $esActual && ! $retrasada,
                    'alerta' => $esActual && $retrasada,
                ])>
                    <span class="punto"><x-icono :nombre="$esActual && $retrasada ? 'alerta' : ($i < $posicion || $actual === 'CERRADA' ? 'check' : $icono)" tam="18" /></span>
                    {{ $esActual && $retrasada ? 'Retrasada' : $texto }}
                </li>
            @endforeach
        </ol>
    </div>
@endif
