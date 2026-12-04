{{-- Logo de RentaEquipos. Uso: <x-marca :ruta="route('inicio')" lema /> --}}
@props(['ruta', 'lema' => false])
<a href="{{ $ruta }}" class="marca">
    <img src="{{ asset('img/marca/simbolo.svg') }}" alt="" width="38" height="38" class="marca-simbolo">
    <span>
        <img src="{{ asset('img/marca/nombre-claro.svg') }}" alt="RentaEquipos" width="137" height="22" class="marca-nombre">
        @if ($lema)<small>Alquiler de equipos</small>@endif
    </span>
</a>
