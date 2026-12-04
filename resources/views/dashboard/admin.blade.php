@extends('layouts.app')
@php($u = auth()->user())
@section('titulo', 'Dashboard')
@section('subtitulo', 'Panel de administración · '.now()->locale('es')->translatedFormat('l j \d\e F'))

@section('contenido')
    <section class="banner">
        <div>
            <h2>¡Hola, {{ \Illuminate\Support\Str::of($u->name)->before(' ') }}! 👋</h2>
            <p>Así va el negocio: inventario, reservas activas e ingresos del mes.</p>
        </div>
        <a href="{{ route('admin.reportes') }}" class="boton">Ver reportes <x-icono nombre="flecha" tam="18" /></a>
    </section>

    @include('partials.estadisticas')

    @php($maximo = max(1, ...array_column($ingresosPorMes, 'total')))
    <section class="tarjeta">
        <h2 class="con-icono"><x-icono nombre="grafico" /> Ingresos de los últimos {{ count($ingresosPorMes) }} meses</h2>
        <ol class="columnas">
            @foreach ($ingresosPorMes as $m)
                <li>
                    <span class="columna-valor">$ {{ number_format($m['total']) }}</span>
                    <span class="columna-area" aria-hidden="true"><span style="height: {{ round(max(0, $m['total']) / $maximo * 100, 1) }}%"></span></span>
                    <span class="columna-mes"><abbr title="{{ $m['nombre'] }}">{{ mb_substr($m['nombre'], 0, 3) }}</abbr></span>
                </li>
            @endforeach
        </ol>
        <p class="suave ficha-nota">Alquileres, multas y daños, menos lo devuelto por cancelaciones. El mes actual todavía no termina.</p>
    </section>

    <div class="tarjeta sin-padding">
        <div class="tarjeta-titulo">
            <h2 class="con-icono"><x-icono nombre="calendario" /> Últimas reservas</h2>
        </div>
        @include('partials.tabla-reservas', ['reservas' => $reservas, 'mostrarCliente' => true])
    </div>
@endsection
