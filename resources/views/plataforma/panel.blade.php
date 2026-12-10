@extends('layouts.plataforma')
@section('titulo', 'Panel de la plataforma')

@section('contenido')
    <section class="plataforma-cabecera">
        <h1>Empresas de la plataforma</h1>
        <p class="suave">Cada empresa ve solo sus datos. Desde aquí se crean empresas nuevas y se suspenden las que dejan de usar el sistema.</p>
    </section>

    <div class="tarjeta sin-padding">
        <div class="tabla-scroll">
            <table>
                <thead>
                    <tr><th>Empresa</th><th>Dirección</th><th>RUC</th><th class="numero">Clientes</th><th class="numero">Equipos</th><th class="numero">Reservas</th><th>Estado</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($empresas as $e)
                        <tr>
                            <td><strong>{{ $e->nombre }}</strong></td>
                            <td><a href="{{ $e->url() }}">/e/{{ $e->slug }}</a></td>
                            <td>{{ $e->ruc }}</td>
                            <td class="numero">{{ $e->clientes_count }}</td>
                            <td class="numero">{{ $e->equipos_count }}</td>
                            <td class="numero">{{ $e->reservas_count }}</td>
                            <td><span class="etiqueta {{ $e->activa ? 'verde' : 'rojo' }}">{{ $e->activa ? 'Activa' : 'Suspendida' }}</span></td>
                            <td class="acciones">
                                <form method="POST" action="{{ route('plataforma.empresas.estado', $e) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="boton chico {{ $e->activa ? 'peligro' : 'secundario' }}" aria-label="{{ $e->activa ? 'Suspender' : 'Activar' }} {{ $e->nombre }}">{{ $e->activa ? 'Suspender' : 'Activar' }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="tarjeta" style="margin-top: 24px">
        <h2 style="margin: 0 0 16px">Crear una empresa</h2>
        <form method="POST" action="{{ route('plataforma.empresas.store') }}">
            @csrf
            <div class="fila-campos">
                <div class="campo">
                    <label for="nombre">Nombre</label>
                    <input type="text" id="nombre" name="nombre" value="{{ old('nombre') }}" required maxlength="80">
                    @error('nombre')<div class="error-campo">{{ $message }}</div>@enderror
                </div>
                <div class="campo">
                    <label for="slug">Dirección (/e/...)</label>
                    <input type="text" id="slug" name="slug" value="{{ old('slug') }}" required maxlength="40" placeholder="ej. sonido-andino">
                    @error('slug')<div class="error-campo">{{ $message }}</div>@enderror
                </div>
                <div class="campo">
                    <label for="ruc">RUC</label>
                    <input type="text" id="ruc" name="ruc" value="{{ old('ruc') }}" required inputmode="numeric" maxlength="13" placeholder="13 dígitos, termina en 001">
                    @error('ruc')<div class="error-campo">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="fila-campos">
                <div class="campo">
                    <label for="direccion">Dirección del local</label>
                    <input type="text" id="direccion" name="direccion" value="{{ old('direccion') }}" required maxlength="150">
                    @error('direccion')<div class="error-campo">{{ $message }}</div>@enderror
                </div>
                <div class="campo">
                    <label for="lema">Lema (opcional)</label>
                    <input type="text" id="lema" name="lema" value="{{ old('lema') }}" maxlength="80">
                </div>
                <div class="campo">
                    <label for="color">Color</label>
                    <input type="color" id="color" name="color" value="{{ old('color', '#0f766e') }}">
                </div>
            </div>
            <h3 style="margin: 8px 0 12px">Primer administrador de la empresa</h3>
            <div class="fila-campos">
                <div class="campo">
                    <label for="admin_nombre">Nombre</label>
                    <input type="text" id="admin_nombre" name="admin_nombre" value="{{ old('admin_nombre') }}" required maxlength="120">
                    @error('admin_nombre')<div class="error-campo">{{ $message }}</div>@enderror
                </div>
                <div class="campo">
                    <label for="admin_cedula">Cédula</label>
                    <input type="text" id="admin_cedula" name="admin_cedula" value="{{ old('admin_cedula') }}" required inputmode="numeric" maxlength="10">
                    @error('admin_cedula')<div class="error-campo">{{ $message }}</div>@enderror
                </div>
                <div class="campo">
                    <label for="admin_email">Correo</label>
                    <input type="email" id="admin_email" name="admin_email" value="{{ old('admin_email') }}" required>
                    @error('admin_email')<div class="error-campo">{{ $message }}</div>@enderror
                </div>
                <div class="campo">
                    <label for="admin_password">Contraseña</label>
                    <input type="password" id="admin_password" name="admin_password" required minlength="8" autocomplete="new-password">
                    @error('admin_password')<div class="error-campo">{{ $message }}</div>@enderror
                </div>
            </div>
            <button class="boton"><x-icono nombre="mas" tam="18" /> Crear empresa</button>
        </form>
    </div>
@endsection
