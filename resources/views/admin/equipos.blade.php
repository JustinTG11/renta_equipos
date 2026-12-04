@extends('layouts.app')
@section('titulo', 'Equipos')

@section('contenido')
    <div class="tarjeta">
        <h2 class="con-icono"><x-icono nombre="mas" /> Registrar equipo</h2>
        <form method="POST" action="{{ route('admin.equipos.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="fila-campos">
                @include('partials.campos-equipo', ['equipo' => null])
                <div class="campo">
                    <label for="imagen">Foto (opcional)</label>
                    <input type="file" id="imagen" name="imagen" accept="image/jpeg,image/png,image/webp">
                    <small>JPG, PNG o WEBP, máximo 3 MB.</small>
                </div>
            </div>
            <button type="submit" class="boton"><x-icono nombre="check" tam="18" /> Registrar equipo</button>
        </form>
    </div>

    <div class="tarjeta sin-padding">
        <div class="tabla-scroll">
            <table>
                <thead>
                    <tr><th>Equipo</th><th class="numero">Tarifa</th><th class="numero">Depósito</th><th class="numero">Alquileres</th><th>Estado</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($equipos as $e)
                        <tr>
                            <td>
                                <div class="persona">
                                    @include('partials.miniatura-equipo', ['equipo' => $e, 'tam' => 48])
                                    <div>
                                        <strong>{{ $e->nombre }}</strong><br><small>{{ $e->categoria->nombre }} · {{ $e->marca }} · {{ $e->numero_serie }}</small>
                                        <div class="foto-acciones">
                                        <a href="{{ route('admin.equipos.editar', $e) }}" class="boton chico secundario" aria-label="Editar {{ $e->nombre }}">Editar</a>
                                        <form method="POST" action="{{ route('admin.equipos.imagen', $e) }}" enctype="multipart/form-data" class="subir-foto">
                                            @csrf
                                            <label class="boton chico secundario" title="Subir o cambiar la foto">
                                                <x-icono nombre="camara" tam="15" /> {{ $e->imagen ? 'Cambiar' : 'Subir' }}
                                                <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp" onchange="this.form.submit()" aria-label="Foto de {{ $e->nombre }}">
                                            </label>
                                            <noscript><button class="boton chico">Guardar</button></noscript>
                                        </form>
                                        @if ($e->imagen)
                                            <form method="POST" action="{{ route('admin.equipos.imagen.quitar', $e) }}" onsubmit="return confirm('¿Quitar la foto de {{ $e->nombre }}?')">
                                                @csrf @method('DELETE')
                                                <button class="boton chico enlace" title="Quitar foto">Quitar</button>
                                            </form>
                                        @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="numero">S/ {{ number_format((float) $e->tarifa_diaria, 2) }}</td>
                            <td class="numero">S/ {{ number_format((float) $e->monto_deposito, 2) }}</td>
                            <td class="numero">{{ $e->reserva_items_count }}</td>
                            <td>@include('partials.estado', ['estado' => $e->estado])</td>
                            <td class="acciones">
                                <form method="POST" action="{{ route('admin.equipos.estado', $e) }}">
                                    @csrf @method('PATCH')
                                    <select name="estado" onchange="this.form.submit()" aria-label="Cambiar estado de {{ $e->nombre }}" style="width: auto">
                                        @foreach ($estados as $s)
                                            <option value="{{ $s->value }}" @selected($e->estado === $s)>{{ $s->etiqueta() }}</option>
                                        @endforeach
                                    </select>
                                    <noscript><button class="boton chico">Cambiar</button></noscript>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    {{ $equipos->links() }}
@endsection
