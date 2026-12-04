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

    <div class="tarjeta sin-padding">
        <div class="tarjeta-titulo">
            <h2 class="con-icono"><x-icono nombre="calendario" /> {{ $titulo }}</h2>
        </div>
        @include('partials.tabla-reservas', ['reservas' => $reservas, 'mostrarCliente' => $u->esPersonal()])
    </div>
@endsection
