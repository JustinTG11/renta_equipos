@extends('layouts.app')
@section('titulo', 'Editar equipo')
@section('subtitulo', $equipo->nombre.' · Serie '.$equipo->numero_serie)

@section('contenido')
    <div class="tarjeta">
        <form method="POST" action="{{ route('admin.equipos.update', $equipo) }}">
            @csrf @method('PUT')
            <div class="fila-campos">
                @include('partials.campos-equipo', ['equipo' => $equipo])
            </div>
            <div class="aviso info" style="margin-bottom: 16px">
                <x-icono nombre="etiqueta" />
                <div>La tarifa y el depósito nuevos solo se aplican a las reservas que se creen desde ahora.</div>
            </div>
            <div class="botones">
                <button type="submit" class="boton"><x-icono nombre="check" tam="18" /> Guardar cambios</button>
                <a href="{{ route('admin.equipos') }}" class="boton secundario">Volver sin guardar</a>
            </div>
        </form>
    </div>
@endsection
