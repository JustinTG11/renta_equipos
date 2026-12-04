@extends('layouts.app')
@section('titulo', 'Reportes')

@section('contenido')
    <form method="GET" class="tarjeta filtros">
        <div class="campo">
            <label for="desde">Desde</label>
            <input type="date" id="desde" name="desde" value="{{ $ingresos['desde'] }}">
        </div>
        <div class="campo">
            <label for="hasta">Hasta</label>
            <input type="date" id="hasta" name="hasta" value="{{ $ingresos['hasta'] }}">
        </div>
        <button type="submit" class="boton"><x-icono nombre="calendario" tam="17" /> Ver periodo</button>
    </form>

    <div class="estadisticas">
        <div class="tarjeta estadistica">
            <span class="chip-icono verde"><x-icono nombre="dinero" tam="24" /></span>
            <div>
                <div class="valor">S/ {{ number_format($ingresos['resumen']['ingresos_del_negocio'], 2) }}</div>
                <div class="texto">Ingresos del negocio<br><small>alquileres + multas + daños − cancelaciones</small></div>
            </div>
        </div>
        <div class="tarjeta estadistica">
            <span class="chip-icono azul"><x-icono nombre="tarjeta" tam="24" /></span>
            <div>
                <div class="valor">S/ {{ number_format($ingresos['resumen']['entradas_de_caja'], 2) }}</div>
                <div class="texto">Entradas de caja<br><small>incluye depósitos</small></div>
            </div>
        </div>
        <div class="tarjeta estadistica">
            <span class="chip-icono rojo"><x-icono nombre="devolver" tam="24" /></span>
            <div>
                <div class="valor">S/ {{ number_format($ingresos['resumen']['salidas_de_caja'], 2) }}</div>
                <div class="texto">Salidas de caja<br><small>reembolsos</small></div>
            </div>
        </div>
    </div>

    <div class="dos-columnas">
        <div class="tarjeta sin-padding">
            <h2 class="con-icono"><x-icono nombre="grafico" /> Equipos más alquilados</h2>
            @if ($ranking->isEmpty())
                <div class="vacio"><x-icono nombre="grafico" tam="40" />Todavía no hay alquileres.</div>
            @else
                @php($maximo = max(1, (float) $ranking->max('veces_alquilado')))
                <ol class="ranking">
                    @foreach ($ranking as $i => $fila)
                        <li>
                            <span class="puesto">{{ $i + 1 }}</span>
                            <span class="nombre">{{ $fila->nombre }}</span>
                            <span class="cifra">{{ $fila->veces_alquilado }} {{ $fila->veces_alquilado == 1 ? 'alquiler' : 'alquileres' }}</span>
                            <span class="barra"><span style="width: {{ round($fila->veces_alquilado / $maximo * 100, 1) }}%"></span></span>
                            <span class="detalle">S/ {{ number_format((float) $fila->ingresos, 2) }} · {{ $fila->dias_alquilado }} día(s) · Serie {{ $fila->numero_serie }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>

        <div class="tarjeta sin-padding">
            <h2 class="con-icono"><x-icono nombre="dinero" /> Pagos por tipo</h2>
            @if ($ingresos['por_tipo']->isEmpty())
                <div class="vacio"><x-icono nombre="dinero" tam="40" />Sin movimientos en el periodo.</div>
            @else
                <table>
                    <thead><tr><th>Tipo</th><th class="numero">Cant.</th><th class="numero">Total</th></tr></thead>
                    <tbody>
                        @foreach ($ingresos['por_tipo'] as $tipo => $fila)
                            <tr>
                                <td>{{ \App\Enums\TipoPago::from($tipo)->etiqueta() }}</td>
                                <td class="numero">{{ $fila['cantidad'] }}</td>
                                <td class="numero">S/ {{ number_format($fila['total'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    <div class="tarjeta sin-padding">
        <h2 class="con-icono"><x-icono nombre="alerta" /> Reservas retrasadas ahora</h2>
        @include('partials.tabla-reservas', ['reservas' => $retrasadas, 'mostrarCliente' => true])
    </div>
@endsection
