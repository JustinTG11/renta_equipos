{{--
    Logo de la empresa actual (o de la plataforma si no hay empresa).
    Uso: <x-marca :ruta="route('inicio')" lema />
    Las empresas sin logo propio se muestran con sus iniciales en un cuadro de su color.
--}}
@props(['ruta', 'lema' => false, 'empresa' => $empresaActual ?? null])
<a href="{{ $ruta }}" class="marca">
    @if (! $empresa || $empresa->archivoLogo('simbolo.svg'))
        <img src="{{ asset($empresa?->archivoLogo('simbolo.svg') ?? 'img/marca/simbolo.svg') }}" alt="" width="38" height="38" class="marca-simbolo">
        <span>
            <img src="{{ asset($empresa?->archivoLogo('nombre-claro.svg') ?? 'img/marca/nombre-claro.svg') }}" alt="{{ $empresa->nombre ?? 'RentaEquipos' }}" width="137" height="22" class="marca-nombre">
            @if ($lema)<small>{{ $empresa?->lema ?? 'Alquiler de equipos' }}</small>@endif
        </span>
    @else
        <span class="marca-iniciales" style="background: {{ $empresa->color }}" aria-hidden="true">{{ $empresa->iniciales() }}</span>
        <span>
            <span class="marca-texto">{{ $empresa->nombre }}</span>
            @if ($lema && $empresa->lema)<small>{{ $empresa->lema }}</small>@endif
        </span>
    @endif
</a>
