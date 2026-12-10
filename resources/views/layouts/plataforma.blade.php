{{-- Páginas de la plataforma SaaS (sin empresa): inicio general, login y panel del superadministrador. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo') · RentaEquipos</title>
    @include('partials.iconos-pestana')
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="publico pagina-plataforma">
    <a href="#contenido" class="saltar">Saltar al contenido</a>

    <header class="pub-cabecera">
        <div class="pub-ancho">
            <x-marca :ruta="route('plataforma.inicio')" :empresa="null" />
            <div class="pub-cuenta plataforma-cuenta">
                <button type="button" class="boton chico secundario" data-instalar hidden>Instalar app</button>
                @if (auth()->user()?->rol === \App\Enums\RolUsuario::SUPERADMIN)
                    <a href="{{ route('plataforma.panel') }}" class="boton chico secundario">Panel</a>
                    <form method="POST" action="{{ route('plataforma.logout') }}">
                        @csrf
                        <button class="boton chico">Cerrar sesión</button>
                    </form>
                @else
                    <a href="{{ route('plataforma.login') }}" class="boton chico secundario">Administrar</a>
                @endif
            </div>
        </div>
    </header>

    <main id="contenido" class="pub-main plataforma" tabindex="-1">
        <div class="pub-ancho">
            @include('partials.avisos')
            @yield('contenido')
        </div>
    </main>

    <footer class="pub-pie">
        <div class="pub-ancho">
            <p>RentaEquipos: plataforma de alquiler de equipos para varias empresas. Proyecto académico; los pagos son simulados.</p>
        </div>
    </footer>
</body>
</html>
