@extends('layouts.invitado')
@section('titulo', 'Iniciar sesión')

@section('contenido')
    <h2>Iniciar sesión</h2>
    <p class="bajada">¡Hola de nuevo! Escribe tu correo y tu contraseña para continuar.</p>
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <div class="campo">
            <label for="email">Correo</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="Escribe tu correo">
        </div>
        <div class="campo">
            <label for="password">Contraseña</label>
            <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Escribe tu contraseña">
        </div>
        <label class="casilla campo"><input type="checkbox" name="recordarme"> Recordarme</label>
        <button type="submit" class="boton ancho">Ingresar <x-icono nombre="flecha" tam="18" /></button>
    </form>
    <p class="suave" style="text-align: center; margin: 18px 0 0">
        ¿No tienes cuenta? <a href="{{ route('registro') }}"><strong>Regístrate</strong></a>
    </p>
@endsection

@section('debajo')
    {{-- Usuarios de DatabaseSeeder. Cada botón envía el mismo formulario de login, ya lleno. --}}
    <section class="demo" aria-labelledby="demo-titulo">
        <h3 id="demo-titulo">¿Solo quieres probar el sistema?</h3>
        <p>Elige un usuario de prueba y entra con un clic, sin escribir nada.</p>
        @foreach ([
            ['Administrador', 'morado', 'admin@renta.test'],
            ['Empleado', 'azul', 'empleado@renta.test'],
            ['Cliente Juan', 'verde', 'juan@renta.test'],
            ['Cliente María', 'verde', 'maria@renta.test'],
        ] as [$nombre, $color, $correo])
            <form method="POST" action="{{ route('login') }}" class="demo-usuario">
                @csrf
                <input type="hidden" name="email" value="{{ $correo }}">
                <input type="hidden" name="password" value="password">
                <div>
                    <span class="etiqueta {{ $color }}">{{ $nombre }}</span>
                    <small>Correo: <b>{{ $correo }}</b></small>
                </div>
                <button type="submit" class="boton chico" aria-label="Entrar como {{ $nombre }}">Entrar</button>
            </form>
        @endforeach
        <p class="demo-clave">Si prefieres escribirlo arriba, la <strong>contraseña</strong> es la misma para todos: <code>password</code></p>
    </section>
@endsection
