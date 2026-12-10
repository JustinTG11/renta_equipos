@extends('layouts.plataforma')
@section('titulo', 'Empresas')

@section('contenido')
    <section class="plataforma-cabecera">
        <h1>Elige la empresa donde quieres alquilar</h1>
        <p class="suave">Cada empresa tiene su propio catálogo, sus clientes y sus facturas. Tu cuenta es de una sola empresa.</p>
    </section>

    @if ($empresas->isEmpty())
        <div class="tarjeta vacio">Todavía no hay empresas activas.</div>
    @else
        <div class="cuadricula">
            @foreach ($empresas as $e)
                <div class="tarjeta empresa-carta">
                    <x-marca :ruta="$e->url()" :empresa="$e" />
                    <p class="suave">{{ $e->lema ?: 'Alquiler de equipos' }}</p>
                    <p><strong>{{ $e->equipos_count }}</strong> {{ $e->equipos_count === 1 ? 'equipo disponible' : 'equipos disponibles' }}</p>
                    <a href="{{ $e->url() }}" class="enlace-flecha">Entrar a {{ $e->nombre }} <x-icono nombre="flecha" tam="16" /></a>
                </div>
            @endforeach
        </div>
    @endif
@endsection
