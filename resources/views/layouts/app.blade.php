<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Inicio') · {{ $empresaActual->nombre ?? 'RentaEquipos' }}</title>
    @include('partials.iconos-pestana')
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
    @php($u = auth()->user())
    @php($rol = $u->rol->value)
    <div class="app">
        <aside class="menu">
          <div class="menu-interior">
            <x-marca :ruta="route('dashboard')" lema />

            <nav class="menu-links" aria-label="Menú principal">
                <div class="menu-titulo">General</div>
                <a href="{{ route('dashboard') }}" @class(['activo' => request()->routeIs('dashboard')])><x-icono nombre="inicio" /> Dashboard</a>
                <a href="{{ route('catalogo') }}" @class(['activo' => request()->routeIs('catalogo', 'equipos.show')])><x-icono nombre="catalogo" /> Catálogo</a>
                @if ($rol === 'cliente')
                    <a href="{{ route('reservas.index') }}" @class(['activo' => request()->routeIs('reservas.*')])><x-icono nombre="calendario" /> Mis reservas</a>
                @else
                    <a href="{{ route('operaciones') }}" @class(['activo' => request()->routeIs('operaciones*') || request()->routeIs('reservas.*')])><x-icono nombre="operaciones" /> Operaciones</a>
                @endif
                @if ($rol === 'admin')
                    <div class="menu-titulo" style="margin-top: 16px">Administración</div>
                    <a href="{{ route('admin.equipos') }}" @class(['activo' => request()->routeIs('admin.equipos*')])><x-icono nombre="caja" /> Equipos</a>
                    <a href="{{ route('admin.usuarios') }}" @class(['activo' => request()->routeIs('admin.usuarios*')])><x-icono nombre="usuarios" /> Usuarios</a>
                    <a href="{{ route('admin.reportes') }}" @class(['activo' => request()->routeIs('admin.reportes')])><x-icono nombre="grafico" /> Reportes</a>
                @endif
            </nav>

            <button type="button" class="menu-instalar" data-instalar hidden><x-icono nombre="flecha" /> Instalar app</button>

            <div class="tarjeta-usuario">
                <x-avatar :usuario="$u" />
                <div class="datos-usuario">
                    <strong>{{ $u->name }}</strong>
                    <small>{{ ucfirst($rol) }}</small>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="boton-salir" title="Cerrar sesión" aria-label="Cerrar sesión"><x-icono nombre="salir" tam="18" /></button>
                </form>
            </div>
          </div>
        </aside>

        <div class="principal">
            <header class="cabecera">
                <div class="cabecera-fila">
                    <div>
                        <h1>@yield('titulo')</h1>
                        @hasSection('subtitulo')<div class="subtitulo">@yield('subtitulo')</div>@endif
                    </div>
                    @yield('acciones')
                </div>
            </header>

            <main>
                @include('partials.avisos')
                @yield('contenido')
            </main>
        </div>
    </div>
</body>
</html>
