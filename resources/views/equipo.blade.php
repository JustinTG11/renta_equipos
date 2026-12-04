@extends(auth()->check() ? 'layouts.app' : 'layouts.publico')
@section('titulo', $equipo->nombre)
@section('subtitulo', $equipo->categoria->nombre.' · '.$equipo->marca.' '.$equipo->modelo)
@section('descripcion', 'Alquila '.$equipo->nombre.' por $ '.number_format((float) $equipo->tarifa_diaria, 2).' al día. Mira sus días libres y reserva en línea.')

@php
    $dolares = fn ($monto) => '$ '.number_format((float) $monto, 2);
    $estilo = $equipo->categoria->estilo();
    $operativo = $equipo->estado === \App\Enums\EstadoEquipo::DISPONIBLE;
    $puedeReservar = $operativo && ! auth()->user()?->esPersonal();
@endphp

@section('contenido')
    <div @class(['ficha', 'pub-ancho pub-ficha' => ! auth()->check()])>
        <a href="{{ auth()->check() ? route('catalogo') : route('inicio').'#equipos' }}" class="ficha-volver">← Volver a los equipos</a>

        <div class="ficha-principal">
            <div class="ficha-foto cat-{{ $estilo['color'] }}">
                @if ($equipo->imagen)
                    <img src="{{ $equipo->imagenUrl() }}" alt="{{ $equipo->nombre }}">
                @else
                    <x-icono :nombre="$estilo['icono']" tam="96" />
                @endif
            </div>

            <div class="tarjeta ficha-datos">
                @guest
                    <h1>{{ $equipo->nombre }}</h1>
                    <p class="suave">{{ $equipo->categoria->nombre }} · {{ $equipo->marca }} {{ $equipo->modelo }}</p>
                @endguest
                <div class="equipo-fila">
                    <div class="ficha-precio">{{ $dolares($equipo->tarifa_diaria) }} <small>por día</small></div>
                    @if (! $operativo)
                        @include('partials.estado', ['estado' => $equipo->estado])
                    @else
                        <span class="etiqueta {{ $ocupadoHoy ? 'naranja' : 'verde' }}">{{ $ocupadoHoy ? 'Ocupado hoy' : 'Libre hoy' }}</span>
                    @endif
                </div>
                @if ($equipo->descripcion)<p>{{ $equipo->descripcion }}</p>@endif
                <dl class="datos">
                    <dt>Depósito (se devuelve)</dt><dd>{{ $dolares($equipo->monto_deposito) }}</dd>
                    <dt>Descuento desde {{ config('alquiler.dias_para_descuento') }} días</dt><dd>{{ (int) round(config('alquiler.porcentaje_descuento') * 100) }} %</dd>
                    <dt>N.º de serie</dt><dd>{{ $equipo->numero_serie }}</dd>
                </dl>

                @if ($puedeReservar)
                    <form method="GET" action="{{ route('reservas.create') }}" class="ficha-reserva">
                        <input type="hidden" name="equipos[]" value="{{ $equipo->id }}">
                        <div class="campo">
                            <label for="desde">Retiro</label>
                            <input type="date" id="desde" name="desde" min="{{ today()->toDateString() }}" value="{{ $sugerida->toDateString() }}" required>
                        </div>
                        <div class="campo">
                            <label for="hasta">Devolución</label>
                            <input type="date" id="hasta" name="hasta" min="{{ today()->addDay()->toDateString() }}" value="{{ $sugeridaFin->toDateString() }}" required>
                        </div>
                        <button type="submit" class="boton ancho"><x-icono nombre="calendario" tam="18" /> Reservar este equipo</button>
                    </form>
                    @guest<p class="suave ficha-nota">Te pediremos iniciar sesión para continuar.</p>@endguest
                @elseif (! $operativo)
                    <div class="aviso info"><x-icono nombre="herramienta" /> <div>Está en mantenimiento. Por ahora no se puede reservar.</div></div>
                @endif
            </div>
        </div>

        <section class="tarjeta" id="calendario">
            <div class="calendario-cabecera">
                <h2 class="con-icono"><x-icono nombre="calendario" /> Días libres y ocupados</h2>
                <div class="botones">
                    @if ($anterior)<a class="boton chico secundario" href="{{ route('equipos.show', [$equipo, 'mes' => $anterior]) }}#calendario">← Mes anterior</a>@endif
                    @if ($siguiente)<a class="boton chico secundario" href="{{ route('equipos.show', [$equipo, 'mes' => $siguiente]) }}#calendario">Mes siguiente →</a>@endif
                </div>
            </div>
            <div class="calendarios">
                @foreach ($meses as $mes)
                    <table class="calendario">
                        <caption>{{ $mes['titulo'] }}</caption>
                        <thead>
                            <tr>
                                @foreach (['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'] as $d)
                                    <th scope="col" abbr="{{ $d }}">{{ mb_substr($d, 0, 2) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($mes['semanas'] as $semana)
                                <tr>
                                    @foreach ($semana as $dia)
                                        @if ($dia)
                                            <td><span @class(['dia', $dia['estado'], 'hoy' => $dia['hoy']])>{{ $dia['numero'] }}<span class="solo-lector"> {{ $dia['estado'] }}{{ $dia['hoy'] ? ', hoy' : '' }}</span></span></td>
                                        @else
                                            <td></td>
                                        @endif
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endforeach
            </div>
            <ul class="calendario-leyenda">
                <li><span class="dia libre" aria-hidden="true"></span> Libre</li>
                <li><span class="dia ocupado" aria-hidden="true"></span> Ocupado</li>
                <li><span class="dia hoy" aria-hidden="true"></span> Hoy</li>
            </ul>
            <p class="suave ficha-nota">El día en que un cliente devuelve el equipo, otro ya puede recogerlo.</p>
        </section>
    </div>
@endsection
