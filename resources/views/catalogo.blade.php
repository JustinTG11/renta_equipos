@extends('layouts.app')
@section('titulo', 'Catálogo de equipos')

@section('contenido')
    @php($sinCategoria = array_filter(\Illuminate\Support\Arr::except($filtros, 'categoria_id')))
    @php($elegida = (int) ($filtros['categoria_id'] ?? 0))
    <nav class="chips" aria-label="Filtrar por categoría">
        <a href="{{ route('catalogo', $sinCategoria) }}" @class(['chip', 'activo' => ! $elegida]) @if (! $elegida) aria-current="true" @endif>Todos</a>
        @foreach ($categorias as $c)
            <a href="{{ route('catalogo', [...$sinCategoria, 'categoria_id' => $c->id]) }}" @class(['chip', 'activo' => $elegida === $c->id]) @if ($elegida === $c->id) aria-current="true" @endif>
                <x-icono :nombre="$c->estilo()['icono']" tam="16" /> {{ $c->nombre }}
            </a>
        @endforeach
    </nav>

    <form method="GET" class="tarjeta filtros">
        <div class="campo">
            <label for="buscar">Buscar</label>
            <div class="campo-icono">
                <x-icono nombre="buscar" tam="17" />
                <input type="text" id="buscar" name="buscar" value="{{ $filtros['buscar'] ?? '' }}" placeholder="Ej.: Sony">
            </div>
        </div>
        @isset($filtros['categoria_id'])<input type="hidden" name="categoria_id" value="{{ $filtros['categoria_id'] }}">@endisset
        <div class="campo">
            <label for="desde">Libre desde</label>
            <input type="date" id="desde" name="desde" value="{{ $filtros['desde'] ?? '' }}">
        </div>
        <div class="campo">
            <label for="hasta">Hasta</label>
            <input type="date" id="hasta" name="hasta" value="{{ $filtros['hasta'] ?? '' }}">
        </div>
        <div class="botones">
            <button type="submit" class="boton"><x-icono nombre="buscar" tam="17" /> Filtrar</button>
            <a href="{{ route('catalogo') }}" class="boton secundario">Limpiar</a>
        </div>
    </form>

    @isset($filtros['desde'])
        <div class="aviso info">
            <x-icono nombre="calendario" />
            Mostrando solo los equipos libres del {{ \Illuminate\Support\Carbon::parse($filtros['desde'])->format('d/m/Y') }}
            al {{ \Illuminate\Support\Carbon::parse($filtros['hasta'])->format('d/m/Y') }}.
        </div>
    @endisset

    @if ($equipos->isEmpty())
        <div class="tarjeta vacio"><x-icono nombre="buscar" tam="40" />No hay equipos que coincidan con la búsqueda.</div>
    @else
        <div class="cuadricula">
            @foreach ($equipos as $e)
                @include('partials.tarjeta-equipo', [
                    'equipo' => $e,
                    'prioritaria' => $loop->index < 3,
                    'fechas' => \Illuminate\Support\Arr::only($filtros, ['desde', 'hasta']),
                ])
            @endforeach
        </div>
        {{ $equipos->links() }}
        @if ($equipos->contains(fn ($e) => $e->imagen))
            <p class="suave" style="font-size: 12.5px">Fotos de demostración: Wikimedia Commons, con licencia libre (autores en <code>database/seeders/imagenes/CREDITOS.md</code>).</p>
        @endif
    @endif
@endsection
