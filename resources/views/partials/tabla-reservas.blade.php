{{-- Tabla de reservas reutilizable. Variables: $reservas, $mostrarCliente (bool) --}}
@if ($reservas->isEmpty())
    <div class="vacio"><x-icono nombre="calendario" tam="40" />No hay reservas para mostrar.</div>
@else
    <div class="tabla-scroll">
        <table>
            <thead>
                <tr>
                    <th>Código</th>
                    @if ($mostrarCliente ?? false)<th>Cliente</th>@endif
                    <th>Equipos</th>
                    <th>Fechas</th>
                    <th>Estado</th>
                    <th class="numero">Total</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($reservas as $r)
                    <tr>
                        <td class="codigo"><strong>{{ $r->codigo }}</strong></td>
                        @if ($mostrarCliente ?? false)
                            <td><span class="persona"><x-avatar :usuario="$r->cliente" chico /> {{ $r->cliente->name }}</span></td>
                        @endif
                        <td class="equipos-celda">{{ $r->items->map(fn ($i) => $i->equipo->nombre)->join(', ') }}</td>
                        <td style="white-space: nowrap">{{ $r->fecha_inicio->format('d/m') }} → {{ $r->fecha_fin->format('d/m/Y') }}</td>
                        <td>@include('partials.estado', ['estado' => $r->estado])</td>
                        <td class="numero"><strong>S/ {{ number_format($r->totalAPagar(), 2) }}</strong></td>
                        <td class="acciones"><a href="{{ route('reservas.show', $r) }}" class="enlace-flecha">Ver <x-icono nombre="flecha" tam="15" /></a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
