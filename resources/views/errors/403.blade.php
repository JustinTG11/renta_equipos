<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sin permiso · {{ $empresaActual->nombre ?? 'RentaEquipos' }}</title>
    @include('partials.iconos-pestana')
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
    <div class="pantalla-error">
        <div class="caja-error tarjeta">
            <div class="numero-grande">403</div>
            <h2 style="margin: 12px 0 8px">Zona restringida</h2>
            <p class="suave">{{ $exception->getMessage() ?: 'No tienes permiso para ver esta página.' }}</p>
            <a href="{{ isset($empresaActual) && $empresaActual ? route('dashboard') : route('plataforma.inicio') }}" class="boton"><x-icono nombre="inicio" tam="18" /> Volver al inicio</a>
        </div>
    </div>
</body>
</html>
