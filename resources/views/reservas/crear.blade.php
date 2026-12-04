@extends('layouts.app')
@section('titulo', 'Nueva reserva')

@section('contenido')
    <form method="POST" action="{{ route('reservas.store') }}" class="dos-columnas">
        @csrf
        <div class="tarjeta">
            <h2 class="con-icono"><span class="paso">1</span> Elige los equipos</h2>
            @php($elegidos = old('equipos', $seleccionados))
            <div class="cuadricula" style="grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 10px">
                @foreach ($equipos as $e)
                    @php($estilo = $e->categoria->estilo())
                    <label class="opcion-equipo cat-{{ $estilo['color'] }}">
                        <input type="checkbox" name="equipos[]" value="{{ $e->id }}" @checked(in_array($e->id, array_map('intval', (array) $elegidos)))>
                        @include('partials.miniatura-equipo', ['equipo' => $e, 'tam' => 52])
                        <span>
                            <strong>{{ $e->nombre }}</strong><br>
                            <small>{{ $e->categoria->nombre }} · S/ {{ number_format((float) $e->tarifa_diaria, 2) }}/día · depósito S/ {{ number_format((float) $e->monto_deposito, 2) }}</small>
                        </span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="tarjeta">
            <h2 class="con-icono"><span class="paso">2</span> Elige las fechas</h2>
            <div class="campo">
                <label for="fecha_inicio">Recojo</label>
                <input type="date" id="fecha_inicio" name="fecha_inicio" value="{{ old('fecha_inicio', $desde) }}" min="{{ today()->toDateString() }}" required>
            </div>
            <div class="campo">
                <label for="fecha_fin">Devolución</label>
                <input type="date" id="fecha_fin" name="fecha_fin" value="{{ old('fecha_fin', $hasta) }}" required>
            </div>
            <div class="aviso info" style="margin-bottom: 16px">
                <x-icono nombre="etiqueta" />
                <ul style="margin: 0; padding-left: 16px">
                    <li>Desde 7 días tienes <strong>15 % de descuento</strong>.</li>
                    <li>El depósito se devuelve al final si no hay multas ni daños.</li>
                    <li>Tienes <strong>{{ config('alquiler.plazo_pago_minutos') }} minutos</strong> para pagar.</li>
                </ul>
            </div>
            <button type="submit" class="boton ancho"><x-icono nombre="check" tam="18" /> Crear reserva</button>
        </div>
    </form>
@endsection
