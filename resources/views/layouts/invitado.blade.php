<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo') · {{ $empresaActual->nombre ?? 'RentaEquipos' }}</title>
    @include('partials.iconos-pestana')
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
    <div class="pantalla-invitado">
        <section class="panel-bienvenida">
            <x-marca :ruta="route('inicio')" />
            @if ($vitrina->isNotEmpty())
                @include('partials.vitrina')
            @endif
            <div class="lema">
                <h1>Alquila el equipo que necesitas, cuando lo necesitas.</h1>
                <p>Reserva en línea y recoge en el almacén.</p>
            </div>
        </section>

        <section class="panel-formulario">
            <div class="caja-login">
                @include('partials.avisos')
                <div class="tarjeta tarjeta-login">@yield('contenido')</div>
                @yield('debajo')
            </div>
        </section>
    </div>
</body>
</html>
