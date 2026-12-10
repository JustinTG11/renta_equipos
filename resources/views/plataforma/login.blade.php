@extends('layouts.plataforma')
@section('titulo', 'Administrar la plataforma')

@section('contenido')
    <div class="tarjeta tarjeta-login plataforma-login">
        <h2>Administrar la plataforma</h2>
        <p class="bajada">Solo para el superadministrador. Si eres cliente o empleado, entra desde la página de tu empresa.</p>
        <form method="POST" action="{{ route('plataforma.login') }}">
            @csrf
            <div class="campo">
                <label for="email">Correo</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            </div>
            <div class="campo">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" required autocomplete="current-password">
            </div>
            <button type="submit" class="boton ancho">Ingresar <x-icono nombre="flecha" tam="18" /></button>
        </form>
        <p class="demo-clave">Usuario de prueba: <code>plataforma@renta.test</code> · contraseña <code>password</code></p>
    </div>
@endsection
