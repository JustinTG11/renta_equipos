@extends('layouts.app')
@php($u = auth()->user())
@section('titulo', 'Dashboard')
@section('subtitulo', 'Panel de '.$u->rol->value.' · '.now()->locale('es')->translatedFormat('l j \d\e F'))

@section('contenido')
    <section class="banner">
        <div>
            <h2>¡Hola, {{ \Illuminate\Support\Str::of($u->name)->before(' ') }}! 👋</h2>
            <p>{{ $mensaje }}</p>
        </div>
        <a href="{{ $accion['ruta'] }}" class="boton">{{ $accion['texto'] }} <x-icono nombre="flecha" tam="18" /></a>
    </section>

    <div class="estadisticas">
        @foreach ($tarjetas as $t)
            <div class="tarjeta estadistica">
                <span class="chip-icono {{ $t['color'] ?? 'primario' }}"><x-icono :nombre="$t['icono'] ?? 'rayo'" tam="24" /></span>
                <div>
                    <div class="valor">{{ $t['valor'] }}</div>
                    <div class="texto">{{ $t['texto'] }}</div>
                </div>
            </div>
        @endforeach
    </div>

    @isset($ingresosPorMes)
        @php($maximo = max(1, ...array_column($ingresosPorMes, 'total')))
        <section class="tarjeta">
            <h2 class="con-icono"><x-icono nombre="grafico" /> Ingresos de los últimos {{ count($ingresosPorMes) }} meses</h2>
            <ol class="columnas">
                @foreach ($ingresosPorMes as $m)
                    <li>
                        <span class="columna-valor">S/ {{ number_format($m['total']) }}</span>
                        <span class="columna-area" aria-hidden="true"><span style="height: {{ round(max(0, $m['total']) / $maximo * 100, 1) }}%"></span></span>
                        <span class="columna-mes"><abbr title="{{ $m['nombre'] }}">{{ mb_substr($m['nombre'], 0, 3) }}</abbr></span>
                    </li>
                @endforeach
            </ol>
            <p class="suave ficha-nota">Alquileres, multas y daños, menos lo devuelto por cancelaciones. El mes actual todavía no termina.</p>
        </section>
    @endisset

    <div class="tarjeta sin-padding">
        <div class="tarjeta-titulo">
            <h2 class="con-icono"><x-icono nombre="calendario" /> {{ $titulo }}</h2>
        </div>
        @include('partials.tabla-reservas', ['reservas' => $reservas, 'mostrarCliente' => $u->esPersonal()])
    </div>
@endsection
