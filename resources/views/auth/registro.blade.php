@extends('layouts.invitado')
@section('titulo', 'Crear cuenta')

@section('contenido')
    <h2>Crear cuenta</h2>
    <p class="bajada">Regístrate como cliente y reserva tu primer equipo hoy.</p>
    <form method="POST" action="{{ route('registro') }}">
        @csrf
        <div class="campo">
            <label for="name">Nombre completo</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
        </div>
        <div class="fila-campos">
            <div class="campo">
                <label for="cedula">Cédula</label>
                <input type="text" id="cedula" name="cedula" value="{{ old('cedula') }}" required inputmode="numeric" maxlength="10" placeholder="10 números">
            </div>
            <div class="campo">
                <label for="telefono">Teléfono</label>
                <input type="text" id="telefono" name="telefono" value="{{ old('telefono') }}" inputmode="tel">
            </div>
        </div>
        <div class="campo">
            <label for="email">Correo</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email">
        </div>
        <div class="campo">
            <label for="password">Contraseña (mínimo 8 caracteres)</label>
            <input type="password" id="password" name="password" required autocomplete="new-password">
        </div>
        <div class="campo">
            <label for="password_confirmation">Repite la contraseña</label>
            <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
        </div>
        <button type="submit" class="boton ancho">Crear cuenta</button>
    </form>
    <p class="suave" style="text-align: center; margin: 16px 0 0">
        ¿Ya tienes cuenta? <a href="{{ route('login') }}"><strong>Inicia sesión</strong></a>
    </p>
@endsection
