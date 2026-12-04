@extends('layouts.app')
@section('titulo', 'Mis reservas')
@section('acciones')
    <a href="{{ route('catalogo') }}" class="boton"><x-icono nombre="mas" tam="18" /> Nueva reserva</a>
@endsection

@section('contenido')
    @php($deuda = (float) auth()->user()->deuda)
    @if ($deuda > 0)
        <div class="tarjeta">
            <h2 class="texto-rojo con-icono"><x-icono nombre="alerta" /> Tienes una deuda de S/ {{ number_format($deuda, 2) }}</h2>
            <p class="suave">Mientras tengas deuda no puedes hacer reservas nuevas. Se generó porque las multas o los daños superaron tu depósito.</p>
            <form method="POST" action="{{ route('deuda.pagar') }}" class="filtros">
                @csrf
                <div class="campo">
                    <label for="monto">Monto a pagar (S/)</label>
                    <input type="number" id="monto" name="monto" step="0.01" min="0.01" max="{{ $deuda }}" value="{{ $deuda }}" required>
                </div>
                <div class="campo">
                    <label for="metodo">Método de pago</label>
                    <select id="metodo" name="metodo">
                        @foreach (\App\Enums\MetodoPago::cases() as $m)
                            <option value="{{ $m->value }}">{{ ucfirst(strtolower($m->value)) }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="boton peligro"><x-icono nombre="tarjeta" tam="18" /> Pagar deuda</button>
            </form>
        </div>
    @endif

    <div class="tarjeta sin-padding">
        @include('partials.tabla-reservas', ['reservas' => $reservas])
    </div>
    {{ $reservas->links() }}
@endsection
