@extends('layouts.app')
@section('titulo', 'Usuarios')

@section('contenido')
    <div class="tarjeta sin-padding">
        <div class="tabla-scroll">
            <table>
                <thead>
                    <tr><th>Nombre</th><th>Correo</th><th>Cédula</th><th>Rol</th><th class="numero">Reservas</th><th class="numero">Deuda</th><th>Estado</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($usuarios as $usr)
                        <tr>
                            <td><span class="persona"><x-avatar :usuario="$usr" chico /> <strong>{{ $usr->name }}</strong></span></td>
                            <td>{{ $usr->email }}</td>
                            <td>{{ $usr->cedula }}</td>
                            <td><span class="etiqueta {{ ['admin' => 'morado', 'empleado' => 'azul', 'cliente' => 'gris'][$usr->rol->value] }}">{{ ucfirst($usr->rol->value) }}</span></td>
                            <td class="numero">{{ $usr->reservas_count }}</td>
                            <td class="numero {{ (float) $usr->deuda > 0 ? 'texto-rojo' : '' }}">$ {{ number_format((float) $usr->deuda, 2) }}</td>
                            <td><span class="etiqueta {{ $usr->bloqueado ? 'rojo' : 'verde' }}">{{ $usr->bloqueado ? 'Bloqueado' : 'Activo' }}</span></td>
                            <td class="acciones">
                                @unless ($usr->is(auth()->user()))
                                    <form method="POST" action="{{ route('admin.usuarios.bloqueo', $usr) }}">
                                        @csrf
                                        <button class="boton chico {{ $usr->bloqueado ? 'secundario' : 'peligro' }}">{{ $usr->bloqueado ? 'Desbloquear' : 'Bloquear' }}</button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    {{ $usuarios->links() }}
@endsection
