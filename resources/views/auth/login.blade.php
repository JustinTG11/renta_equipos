@extends('layouts.invitado')
@section('titulo', 'Iniciar sesión')

@section('contenido')
    <h2>Iniciar sesión</h2>
    <p class="bajada">¡Hola de nuevo! Ingresa con tu correo para continuar.</p>
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <div class="campo">
            <label for="email">Correo</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        </div>
        <div class="campo">
            <label for="password">Contraseña</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>
        <label class="casilla campo"><input type="checkbox" name="recordarme"> Recordarme</label>
        <button type="submit" class="boton ancho">Ingresar <x-icono nombre="flecha" tam="18" /></button>
    </form>
    <p class="suave" style="text-align: center; margin: 18px 0 0">
        ¿No tienes cuenta? <a href="{{ route('registro') }}"><strong>Regístrate</strong></a>
    </p>
@endsection

@section('debajo')
    <div class="demo">
        <strong>Usuarios de prueba</strong> · contraseña <code>password</code>
        <div class="demo-usuarios">
            <span class="etiqueta morado">Admin</span> <code>admin@renta.test</code>
            <span class="etiqueta azul">Empleado</span> <code>empleado@renta.test</code>
            <span class="etiqueta verde">Cliente</span> <span><code>juan@renta.test</code> <code>maria@renta.test</code></span>
        </div>
    </div>
@endsection
