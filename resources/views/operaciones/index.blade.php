@extends('layouts.app')
@section('titulo', 'Operaciones del almacén')

@section('contenido')
    <nav class="chips" aria-label="Filtrar por estado">
        <a href="{{ route('operaciones') }}" @class(['chip primario', 'activo' => ! $estado])>Por atender <span class="contador">{{ $pendientes }}</span></a>
        @foreach (\App\Enums\EstadoReserva::cases() as $e)
            <a href="{{ route('operaciones', ['estado' => $e->value]) }}" @class(['chip', $e->color(), 'activo' => $estado === $e->value])>
                {{ $e->etiqueta() }} <span class="contador">{{ $conteos[$e->value] ?? 0 }}</span>
            </a>
        @endforeach
    </nav>

    <div class="tarjeta sin-padding">
        @if ($reservas->isEmpty())
            <div class="vacio"><x-icono nombre="check" tam="40" />No hay reservas en este estado. ¡Todo al día!</div>
        @else
            <div class="tabla-scroll">
                <table>
                    <thead>
                        <tr><th>Código</th><th>Cliente</th><th>Equipos</th><th>Fechas</th><th>Estado</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($reservas as $r)
                            <tr>
                                <td class="codigo"><a href="{{ route('reservas.show', $r) }}" class="codigo-pill">{{ $r->codigo }}</a></td>
                                <td><span class="persona"><x-avatar :usuario="$r->cliente" chico /><span>{{ $r->cliente->name }}<br><small>Cédula {{ $r->cliente->cedula }}</small></span></span></td>
                                <td class="equipos-celda">{{ $r->items->map(fn ($i) => $i->equipo->nombre)->join(', ') }}</td>
                                <td class="sin-corte">{{ $r->fecha_inicio->format('d/m') }} → {{ $r->fecha_fin->format('d/m/Y') }}</td>
                                <td>@include('partials.estado', ['estado' => $r->estado])</td>
                                <td class="acciones">
                                    @switch($r->estado->value)
                                        @case('CONFIRMADA')
                                            @if (today()->gte($r->fecha_inicio))
                                                <form method="POST" action="{{ route('operaciones.entregar', $r) }}">@csrf
                                                    <button class="boton chico azul"><x-icono nombre="camion" tam="15" /> Entregar</button>
                                                </form>
                                            @else
                                                <small>Desde el {{ $r->fecha_inicio->format('d/m') }}</small>
                                            @endif
                                            @break
                                        @case('EN_CURSO')
                                        @case('RETRASADA')
                                            <form method="POST" action="{{ route('operaciones.devolver', $r) }}">@csrf
                                                <button class="boton chico"><x-icono nombre="devolver" tam="15" /> Recibir devolución</button>
                                            </form>
                                            @break
                                        @case('DEVUELTA')
                                            <a class="boton chico naranja" href="{{ route('operaciones.inspeccion', $r) }}"><x-icono nombre="escudo" tam="15" /> Inspeccionar</a>
                                            @break
                                        @default
                                            <a href="{{ route('reservas.show', $r) }}" class="enlace-flecha">Ver <x-icono nombre="flecha" tam="15" /></a>
                                    @endswitch
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    {{ $reservas->links() }}
@endsection
