@extends('layouts.app')
@section('titulo', 'Catálogo de equipos')

@section('contenido')
    <form method="GET" class="tarjeta filtros">
        <div class="campo">
            <label for="buscar">Buscar</label>
            <div class="campo-icono">
                <x-icono nombre="buscar" tam="17" />
                <input type="text" id="buscar" name="buscar" value="{{ $filtros['buscar'] ?? '' }}" placeholder="Ej.: Sony">
            </div>
        </div>
        <div class="campo">
            <label for="categoria_id">Categoría</label>
            <select id="categoria_id" name="categoria_id">
                <option value="">Todas</option>
                @foreach ($categorias as $c)
                    <option value="{{ $c->id }}" @selected(($filtros['categoria_id'] ?? null) == $c->id)>{{ $c->nombre }}</option>
                @endforeach
            </select>
        </div>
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
                @php($estilo = $e->categoria->estilo())
                <article class="tarjeta equipo cat-{{ $estilo['color'] }}">
                    <div @class(['equipo-portada', 'con-foto' => $e->imagen])>
                        @if ($e->imagen)
                            <img src="{{ $e->imagenUrl() }}" alt="Foto de {{ $e->nombre }}" loading="lazy">
                        @else
                            <x-icono :nombre="$estilo['icono']" tam="54" />
                        @endif
                        <span class="pastilla"><x-icono :nombre="$estilo['icono']" tam="13" /> {{ $e->categoria->nombre }}</span>
                    </div>
                    <div class="equipo-cuerpo">
                        <h3>{{ $e->nombre }}</h3>
                        <small>{{ $e->marca }} {{ $e->modelo }} · Serie {{ $e->numero_serie }}</small>
                        <small><x-icono nombre="escudo" tam="14" /> Depósito de garantía: S/ {{ number_format((float) $e->monto_deposito, 2) }}</small>
                        <div class="precio">S/ {{ number_format((float) $e->tarifa_diaria, 2) }} <small class="suave">por día</small></div>
                        @if (auth()->user()->rol->value === 'cliente')
                            <a class="boton" href="{{ route('reservas.create', array_filter(['equipos' => [$e->id], 'desde' => $filtros['desde'] ?? null, 'hasta' => $filtros['hasta'] ?? null])) }}"><x-icono nombre="calendario" tam="17" /> Reservar</a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
        {{ $equipos->links() }}
        @if ($equipos->contains(fn ($e) => $e->imagen))
            <p class="suave" style="font-size: 12.5px">Fotos de demostración: Wikimedia Commons, con licencia libre (autores en <code>database/seeders/imagenes/CREDITOS.md</code>).</p>
        @endif
    @endif
@endsection
