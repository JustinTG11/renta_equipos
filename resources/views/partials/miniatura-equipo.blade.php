{{-- Foto pequeña del equipo o, si no tiene, su ícono de categoría. Variables: $equipo, $tam (px) --}}
@php($estilo = $equipo->categoria->estilo())
@php($tam = $tam ?? 38)
@if ($equipo->imagen)
    <img class="miniatura" src="{{ $equipo->imagenUrl() }}" alt="{{ $equipo->nombre }}" width="{{ $tam }}" height="{{ $tam }}" loading="lazy">
@else
    <span class="mini-icono cat-{{ $estilo['color'] }}" style="width: {{ $tam }}px; height: {{ $tam }}px"><x-icono :nombre="$estilo['icono']" :tam="round($tam / 2)" /></span>
@endif
