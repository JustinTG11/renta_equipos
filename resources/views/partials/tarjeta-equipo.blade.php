{{-- Tarjeta de un equipo (inicio y catálogo). Variables: $equipo, $ocupadosHoy (ids), $fechas (opcional), $prioritaria (opcional) --}}
@php($estilo = $equipo->categoria->estilo())
@php($ocupado = in_array($equipo->id, $ocupadosHoy, true))
<article class="tarjeta equipo cat-{{ $estilo['color'] }}">
    <div @class(['equipo-portada', 'con-foto' => $equipo->imagen])>
        @if ($equipo->imagen)
            <img src="{{ $equipo->imagenUrl() }}" alt="" loading="{{ ($prioritaria ?? false) ? 'eager' : 'lazy' }}">
        @else
            <x-icono :nombre="$estilo['icono']" tam="54" />
        @endif
        <span class="pastilla"><x-icono :nombre="$estilo['icono']" tam="13" /> {{ $equipo->categoria->nombre }}</span>
    </div>
    <div class="equipo-cuerpo">
        <h3><a href="{{ route('equipos.show', $equipo) }}" class="equipo-enlace">{{ $equipo->nombre }}</a></h3>
        <small>{{ $equipo->marca }} {{ $equipo->modelo }}</small>
        <small><x-icono nombre="escudo" tam="14" /> Depósito de garantía: S/ {{ number_format((float) $equipo->monto_deposito, 2) }}</small>
        <div class="equipo-fila">
            <div class="precio">S/ {{ number_format((float) $equipo->tarifa_diaria, 2) }} <small class="suave">por día</small></div>
            <span class="etiqueta {{ $ocupado ? 'naranja' : 'verde' }}">{{ $ocupado ? 'Ocupado hoy' : 'Libre hoy' }}</span>
        </div>
        @if (! auth()->user()?->esPersonal())
            <a class="boton" href="{{ route('reservas.create', array_filter(['equipos' => [$equipo->id], ...($fechas ?? [])])) }}" aria-label="Reservar {{ $equipo->nombre }}"><x-icono nombre="calendario" tam="17" /> Reservar</a>
        @endif
    </div>
</article>
