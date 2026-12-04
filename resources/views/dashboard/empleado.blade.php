@extends('layouts.app')
@section('titulo', '¡Hola, '.\Illuminate\Support\Str::before(auth()->user()->name, ' ').'!')
@section('subtitulo', ucfirst(now()->locale('es')->translatedFormat('l j \d\e F')))

@section('contenido')
    <section class="banner">
        <div>
            <h2>{{ $tareas === 0 ? 'Todo al día en el almacén' : ($tareas === 1 ? 'Tienes 1 tarea pendiente' : "Tienes {$tareas} tareas pendientes") }}</h2>
            <p>{{ $tareas === 0 ? 'No hay entregas, devoluciones ni inspecciones por hacer ahora.' : 'Puedes resolverlas desde aquí, sin entrar a cada reserva.' }}</p>
        </div>
        <a href="{{ route('operaciones') }}" class="boton">Ver todas las reservas <x-icono nombre="flecha" tam="18" /></a>
    </section>

    @include('partials.estadisticas')

    <div class="tablero">
        @foreach ($columnas as $col)
            <section class="tablero-columna {{ $col['color'] }}">
                <h2 class="con-icono"><x-icono :nombre="$col['icono']" /> {{ $col['titulo'] }} <span class="contador">{{ $col['reservas']->count() }}</span></h2>
                @forelse ($col['reservas'] as $r)
                    @php($atraso = $col['accion'] === 'devolver' ? (int) $r->fecha_fin->diffInDays(today(), false) : 0)
                    <article @class(['tarjeta', 'tarea', 'atrasada' => $atraso > 0])>
                        <div class="tarea-cliente">
                            <x-avatar :usuario="$r->cliente" chico />
                            <div>
                                <strong>{{ $r->cliente->name }}</strong>
                                <small>Cédula {{ $r->cliente->cedula }}@if ($r->cliente->telefono) · <a href="tel:{{ $r->cliente->telefono }}">{{ $r->cliente->telefono }}</a>@endif</small>
                            </div>
                        </div>
                        <ul class="tarea-equipos">
                            @foreach ($r->items as $i)
                                <li>@include('partials.miniatura-equipo', ['equipo' => $i->equipo, 'tam' => 40]) <span>{{ $i->equipo->nombre }}<small>{{ $i->equipo->numero_serie }}</small></span></li>
                            @endforeach
                        </ul>
                        <p class="tarea-nota">
                            @if ($atraso > 0)
                                <span class="etiqueta rojo">{{ $atraso }} {{ $atraso === 1 ? 'día' : 'días' }} de atraso</span>
                            @elseif ($col['accion'] === 'devolver')
                                <span class="etiqueta morado">Vence hoy</span>
                            @elseif ($col['accion'] === 'entregar')
                                <span class="etiqueta azul">{{ $r->fecha_inicio->isToday() ? 'Recoge hoy' : 'Desde el '.$r->fecha_inicio->format('d/m') }}</span>
                            @else
                                <span class="etiqueta naranja">Devuelto el {{ $r->devuelto_en->format('d/m') }}</span>
                            @endif
                            <a href="{{ route('reservas.show', $r) }}">{{ $r->codigo }}</a>
                        </p>
                        @if ($col['accion'] === 'inspeccion')
                            <a class="boton ancho naranja" href="{{ route('operaciones.inspeccion', $r) }}"><x-icono nombre="escudo" tam="17" /> Inspeccionar</a>
                        @else
                            <form method="POST" action="{{ route('operaciones.'.$col['accion'], $r) }}">
                                @csrf
                                <button type="submit" @class(['boton', 'ancho', 'azul' => $col['accion'] === 'entregar'])><x-icono :nombre="$col['icono']" tam="17" /> {{ $col['accion'] === 'entregar' ? 'Entregar equipos' : 'Recibir devolución' }}</button>
                            </form>
                        @endif
                    </article>
                @empty
                    <div class="tablero-vacio"><x-icono nombre="check" tam="28" /> {{ $col['vacio'] }}</div>
                @endforelse
            </section>
        @endforeach
    </div>

    <section class="tarjeta">
        <h2 class="con-icono"><x-icono nombre="calendario" /> Próximos 7 días</h2>
        <ol class="agenda">
            @foreach ($agenda as $a)
                <li @class(['libre' => $a['entregas']->isEmpty() && $a['devoluciones']->isEmpty()])>
                    <strong>{{ $loop->first ? 'Mañana' : ucfirst($a['dia']->locale('es')->translatedFormat('D j')) }}</strong>
                    @foreach (['entregas' => ['Entregar', 'azul'], 'devoluciones' => ['Recibir', 'morado']] as $clave => [$texto, $color])
                        @foreach ($a[$clave] as $r)
                            <a href="{{ route('reservas.show', $r) }}" class="agenda-cita {{ $color }}">{{ $texto }}<small>{{ $r->cliente->name }}</small></a>
                        @endforeach
                    @endforeach
                    @if ($a['entregas']->isEmpty() && $a['devoluciones']->isEmpty())<small>Sin citas</small>@endif
                </li>
            @endforeach
        </ol>
    </section>
@endsection
