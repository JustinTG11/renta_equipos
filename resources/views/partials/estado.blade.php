{{-- Uso: @include('partials.estado', ['estado' => $reserva->estado]) --}}
<span class="etiqueta {{ $estado->color() }}">{{ $estado->etiqueta() }}</span>
