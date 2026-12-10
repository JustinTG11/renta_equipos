<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Empresa suspendida · {{ $empresa->nombre }}</title>
    @include('partials.iconos-pestana')
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
    <div class="pantalla-error">
        <div class="caja-error tarjeta">
            <h2 style="margin: 0 0 8px">{{ $empresa->nombre }} no está disponible</h2>
            <p class="suave">La página de esta empresa está suspendida por el momento. Si tienes una reserva, comunícate directamente con la empresa.</p>
            <a href="{{ route('plataforma.inicio') }}" class="boton"><x-icono nombre="inicio" tam="18" /> Ver otras empresas</a>
        </div>
    </div>
</body>
</html>
