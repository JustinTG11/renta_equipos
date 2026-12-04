@extends('layouts.app')
@section('titulo', 'Inspección')
@section('subtitulo', $reserva->codigo.' · '.$reserva->cliente->name)

@section('contenido')
    <div class="aviso info">
        <x-icono nombre="escudo" />
        <div>Revisa cada equipo. Si tiene un daño, elige la severidad: se cobra un porcentaje de su valor de reposición
        (<strong>leve 10 %</strong>, <strong>moderado 30 %</strong>, <strong>grave 60 %</strong>, <strong>pérdida total 100 %</strong>).
        La multa por retraso de esta reserva es <strong>S/ {{ number_format((float) $reserva->multa_retraso, 2) }}</strong>.</div>
    </div>

    <form method="POST" action="{{ route('operaciones.inspeccion', $reserva) }}">
        @csrf
        @foreach ($reserva->items as $i => $item)
            <div class="tarjeta" style="margin-bottom: 16px">
                <input type="hidden" name="inspecciones[{{ $i }}][reserva_item_id]" value="{{ $item->id }}">
                <div class="persona" style="margin-bottom: 16px">
                    @include('partials.miniatura-equipo', ['equipo' => $item->equipo, 'tam' => 56])
                    <div><strong>{{ $item->equipo->nombre }}</strong><br><small>Serie {{ $item->equipo->numero_serie }} · valor de reposición S/ {{ number_format((float) $item->equipo->valor_reposicion, 2) }}</small></div>
                </div>
                <div class="fila-campos">
                    <div class="campo">
                        <label for="sev-{{ $i }}">Estado del equipo</label>
                        <select id="sev-{{ $i }}" name="inspecciones[{{ $i }}][severidad]">
                            <option value="">Sin daños</option>
                            @foreach ($severidades as $s)
                                <option value="{{ $s->value }}" @selected(old("inspecciones.$i.severidad") === $s->value)>
                                    Daño {{ strtolower(str_replace('_', ' ', $s->value)) }} (S/ {{ number_format((float) $item->equipo->valor_reposicion * $s->porcentaje(), 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="campo">
                        <label for="desc-{{ $i }}">Descripción del daño</label>
                        <input type="text" id="desc-{{ $i }}" name="inspecciones[{{ $i }}][descripcion]" value="{{ old("inspecciones.$i.descripcion") }}" placeholder="Ej.: rayón en el lente">
                    </div>
                </div>
                <div class="campo" style="margin-bottom: 0">
                    <label for="obs-{{ $i }}">Observaciones (opcional)</label>
                    <input type="text" id="obs-{{ $i }}" name="inspecciones[{{ $i }}][observaciones]" value="{{ old("inspecciones.$i.observaciones") }}">
                </div>
            </div>
        @endforeach

        <div class="botones">
            <button type="submit" class="boton naranja"><x-icono nombre="check" tam="18" /> Guardar inspección y liquidar</button>
            <a href="{{ route('reservas.show', $reserva) }}" class="boton secundario">Volver</a>
        </div>
    </form>
@endsection
