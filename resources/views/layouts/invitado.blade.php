<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo') · RentaEquipos</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
    <div class="pantalla-invitado">
        <section class="panel-bienvenida">
            <a href="{{ route('inicio') }}" class="marca" aria-label="RentaEquipos, ir al inicio">
                <span class="logo"><x-icono nombre="camara" tam="20" /></span>
                <span>RentaEquipos</span>
            </a>
            <div>
                <h1>Alquila el equipo que necesitas, cuando lo necesitas.</h1>
                <p>Cámaras, herramientas, instrumentos y sonido. Reserva en línea, paga al instante y recoge en el almacén.</p>
            </div>
            <div class="burbujas">
                <span class="burbuja"><x-icono nombre="camara" /> Cámaras</span>
                <span class="burbuja"><x-icono nombre="herramienta" /> Herramientas</span>
                <span class="burbuja"><x-icono nombre="musica" /> Instrumentos</span>
                <span class="burbuja"><x-icono nombre="parlante" /> Sonido</span>
            </div>
        </section>

        <section class="panel-formulario">
            <div class="caja-login">
                @include('partials.avisos')
                <div>@yield('contenido')</div>
                @yield('debajo')
            </div>
        </section>
    </div>
</body>
</html>
