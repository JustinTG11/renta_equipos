<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo') · {{ $empresaActual->nombre ?? 'RentaEquipos' }}</title>
    <meta name="description" content="@yield('descripcion', 'Alquila cámaras, herramientas, instrumentos y equipos de sonido por días. Reserva en línea y recoge en el almacén.')">
    @include('partials.iconos-pestana')
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="publico">
    <a href="#contenido" class="saltar">Saltar al contenido</a>

    <header class="pub-cabecera">
        <div class="pub-ancho">
            <x-marca :ruta="route('inicio')" />
            <nav class="pub-enlaces" aria-label="Secciones">
                <a href="{{ route('inicio') }}#equipos">Equipos</a>
                <a href="{{ route('inicio') }}#como-funciona">Cómo funciona</a>
                <a href="{{ route('inicio') }}#preguntas">Preguntas</a>
            </nav>
            <div class="pub-cuenta">
                <button type="button" class="boton chico secundario" data-instalar hidden>Instalar app</button>
                @auth
                    <a href="{{ route('dashboard') }}" class="boton chico">Ir a mi panel</a>
                @else
                    <a href="{{ route('login') }}" class="boton chico secundario">Iniciar sesión</a>
                    <a href="{{ route('registro') }}" class="boton chico pub-registro">Crear cuenta</a>
                @endauth
            </div>
        </div>
    </header>

    <main id="contenido" class="pub-main" tabindex="-1">
        @yield('contenido')
    </main>

    <footer class="pub-pie">
        <div class="pub-ancho">
            <div>
                <x-marca :ruta="route('inicio')" />
                <p>Proyecto académico. Los pagos son simulados: no se cobra dinero real.</p>
                <p><a href="{{ route('plataforma.inicio') }}">Otras empresas en RentaEquipos</a></p>
            </div>
            <p>Fotos de Wikimedia Commons con licencia libre. <a href="https://github.com/JustinTG11/renta_equipos/blob/main/database/seeders/imagenes/CREDITOS.md">Ver autores y licencias</a></p>
        </div>
    </footer>
</body>
</html>
