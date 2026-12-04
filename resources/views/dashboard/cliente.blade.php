@extends('layouts.app')
@section('titulo', '¡Hola, '.\Illuminate\Support\Str::before(auth()->user()->name, ' ').'!')
@section('subtitulo', ucfirst(now()->locale('es')->translatedFormat('l j \d\e F')))

@section('contenido')
    @if ($deuda > 0)
        <div class="aviso error" role="alert">
            <x-icono nombre="alerta" />
            <div>Tienes una deuda de <strong>$ {{ number_format($deuda, 2) }}</strong>. Págala para volver a reservar. <a href="{{ route('reservas.index') }}"><strong>Pagar mi deuda</strong></a></div>
        </div>
    @endif

    @if ($principal)
        @php($r = $principal['reserva'])
        @php($foto = $r->items->first(fn ($i) => $i->equipo->imagen)?->equipo)
        <section @class(['banner', 'siguiente', 'urgente' => $principal['urgente']])>
            @if ($foto)
                <div class="siguiente-foto">
                    <img src="{{ $foto->imagenUrl() }}" alt="">
                    @if ($r->items->count() > 1)<span>+{{ $r->items->count() - 1 }}</span>@endif
                </div>
            @endif
            <div class="siguiente-texto">
                <span class="siguiente-estado">{{ $r->estado->etiqueta() }} · {{ $r->codigo }}</span>
                <h2>{{ $principal['titulo'] }}</h2>
                <p><strong>{{ $r->items->map(fn ($i) => $i->equipo->nombre)->join(', ', ' y ') }}</strong></p>
                <p>{{ $principal['detalle'] }}</p>
            </div>
            <a href="{{ route('reservas.show', $r) }}" class="boton">{{ $principal['boton'] }} <x-icono nombre="flecha" tam="18" /></a>
        </section>
    @else
        <section class="banner">
            <div>
                <h2>¿Qué vas a alquilar?</h2>
                <p>No tienes reservas vigentes. Encuentra cámaras, herramientas e instrumentos para tu próximo proyecto.</p>
            </div>
            <a href="{{ route('catalogo') }}" class="boton">Ver el catálogo <x-icono nombre="flecha" tam="18" /></a>
        </section>
    @endif

    @include('partials.estadisticas')

    @if ($otras->isNotEmpty())
        <section>
            <h2>También tienes</h2>
            <div class="pendientes">
                @foreach ($otras as $o)
                    <a href="{{ route('reservas.show', $o['reserva']) }}" class="tarjeta pendiente">
                        @include('partials.miniatura-equipo', ['equipo' => $o['reserva']->items->first()->equipo, 'tam' => 60])
                        <span>
                            <strong @class(['texto-rojo' => $o['urgente']])>{{ $o['titulo'] }}</strong>
                            <small>{{ $o['reserva']->items->map(fn ($i) => $i->equipo->nombre)->join(', ') }}</small>
                        </span>
                        <x-icono nombre="flecha" tam="18" />
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if ($libres->isNotEmpty() && $deuda <= 0)
        <section>
            <div class="titulo-seccion">
                <h2>Libres hoy</h2>
                <a href="{{ route('catalogo') }}" class="enlace-flecha">Ver todo el catálogo <x-icono nombre="flecha" tam="15" /></a>
            </div>
            <div class="cuadricula de-cuatro">
                @foreach ($libres as $e)
                    @include('partials.tarjeta-equipo', ['equipo' => $e, 'ocupadosHoy' => []])
                @endforeach
            </div>
        </section>
    @endif

    <div class="tarjeta sin-padding">
        <div class="tarjeta-titulo">
            <h2 class="con-icono"><x-icono nombre="calendario" /> Mis últimas reservas</h2>
            <a href="{{ route('reservas.index') }}" class="enlace-flecha">Ver todas <x-icono nombre="flecha" tam="15" /></a>
        </div>
        @include('partials.tabla-reservas', ['reservas' => $reservas])
    </div>
@endsection
