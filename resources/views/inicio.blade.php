@extends('layouts.publico')
@section('titulo', $empresaActual->lema ?? 'Alquiler de equipos por días')

@php
    $dolares = fn ($monto) => '$ '.number_format((float) $monto, 2);
    $descuento = (int) round(config('alquiler.porcentaje_descuento') * 100);
    $diasDescuento = config('alquiler.dias_para_descuento');
    $horas = config('alquiler.horas_cancelacion_sin_penalidad');
    $tardio = (int) round(config('alquiler.porcentaje_reembolso_tardio') * 100);
    $esPersonal = auth()->user()?->esPersonal() ?? false;
@endphp

@section('contenido')
    <section class="pub-portada">
        <div class="pub-ancho">
            <div class="pub-portada-texto">
                <h1>Alquila el equipo que necesitas, cuando lo necesitas.</h1>
                <p>Cámaras, herramientas, instrumentos y sonido por días. Reserva en línea, recoge en el almacén y recupera tu depósito al devolver.</p>
                <div class="botones">
                    <a href="#equipos" class="boton pub-blanco">Ver equipos <x-icono nombre="flecha" tam="18" /></a>
                    @guest
                        <a href="{{ route('login') }}" class="boton pub-contorno">Iniciar sesión</a>
                    @endguest
                </div>
            </div>
            @if ($portada->isNotEmpty())
                <div class="pub-collage">
                    @foreach ($portada as $e)
                        <a href="{{ route('equipos.show', $e) }}">
                            <img src="{{ $e->imagenUrl() }}" alt="{{ $e->nombre }}">
                            <span>{{ $e->nombre }}<b>{{ $dolares($e->tarifa_diaria) }} por día</b></span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="pub-seccion" id="equipos">
        <div class="pub-ancho">
            <h2>Elige tu equipo</h2>
            <p class="pub-bajada">Mira el precio, el depósito y los días libres antes de crear una cuenta.</p>
            <nav class="chips" aria-label="Filtrar por categoría">
                <a href="{{ route('inicio') }}#equipos" @class(['chip', 'activo' => ! $categoria]) @if (! $categoria) aria-current="true" @endif>Todos</a>
                @foreach ($categorias as $c)
                    <a href="{{ route('inicio', ['categoria' => $c->id]) }}#equipos" @class(['chip', 'activo' => $categoria?->is($c)]) @if ($categoria?->is($c)) aria-current="true" @endif>
                        <x-icono :nombre="$c->estilo()['icono']" tam="16" /> {{ $c->nombre }}
                    </a>
                @endforeach
            </nav>
            @if ($equipos->isEmpty())
                <div class="tarjeta vacio"><x-icono nombre="caja" tam="40" />Todavía no hay equipos disponibles.</div>
            @else
                <div class="cuadricula">
                    @foreach ($equipos as $e)
                        @include('partials.tarjeta-equipo', ['equipo' => $e])
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="pub-seccion pub-clara" id="como-funciona">
        <div class="pub-ancho">
            <h2>Cómo funciona</h2>
            <ol class="pub-pasos">
                <li><h3>Reserva</h3><p>Elige uno o varios equipos y tus fechas. Ves el total antes de confirmar.</p></li>
                <li><h3>Paga</h3><p>Tienes {{ config('alquiler.plazo_pago_minutos') }} minutos para pagar el alquiler y el depósito. Si no, la reserva se libera.</p></li>
                <li><h3>Recoge</h3><p>El almacén te entrega los equipos desde el día de inicio.</p></li>
                <li><h3>Devuelve</h3><p>Revisamos los equipos contigo y te devolvemos el depósito si todo está bien.</p></li>
            </ol>
        </div>
    </section>

    @if ($ejemplo)
        @php($dias = min(3, $diasDescuento - 1))
        @php($alquiler = (float) $ejemplo->tarifa_diaria * $dias)
        <section class="pub-seccion">
            <div class="pub-ancho pub-ejemplo">
                <div>
                    <h2>Sabes cuánto pagas desde el inicio</h2>
                    <p class="pub-bajada">El depósito no es un cobro extra: es una garantía que vuelve a ti si devuelves a tiempo y sin daños.</p>
                    <p>Desde {{ $diasDescuento }} días, el alquiler tiene <strong>{{ $descuento }} % de descuento</strong>.</p>
                    <a href="{{ route('equipos.show', $ejemplo) }}" class="boton secundario">Ver este equipo <x-icono nombre="flecha" tam="17" /></a>
                </div>
                <div class="tarjeta">
                    <h3>{{ $ejemplo->nombre }}, {{ $dias }} días</h3>
                    <dl class="datos">
                        <dt>Alquiler ({{ $dias }} × {{ $dolares($ejemplo->tarifa_diaria) }})</dt><dd>{{ $dolares($alquiler) }}</dd>
                        <dt>Depósito de garantía</dt><dd>{{ $dolares($ejemplo->monto_deposito) }}</dd>
                        <dt class="total">Pagas al reservar</dt><dd class="total">{{ $dolares($alquiler + (float) $ejemplo->monto_deposito) }}</dd>
                        <dt>Te devolvemos al final</dt><dd class="texto-verde">− {{ $dolares($ejemplo->monto_deposito) }}</dd>
                        <dt class="total">Te costó</dt><dd class="total">{{ $dolares($alquiler) }}</dd>
                    </dl>
                </div>
            </div>
        </section>
    @endif

    <section class="pub-seccion pub-clara" id="preguntas">
        <div class="pub-ancho pub-preguntas">
            <h2>Preguntas frecuentes</h2>
            <div>
                <details open>
                    <summary>¿Cuándo me devuelven el depósito?</summary>
                    <p>Cuando el almacén termina de revisar los equipos. Si no hubo atraso ni daños, se devuelve completo.</p>
                </details>
                <details>
                    <summary>¿Qué pasa si devuelvo tarde?</summary>
                    <p>Por cada día de atraso se cobra {{ config('alquiler.factor_multa_retraso') }} veces la tarifa diaria de cada equipo. Se descuenta del depósito.</p>
                </details>
                <details>
                    <summary>¿Y si el equipo se daña?</summary>
                    <p>
                        Se cobra una parte del valor del equipo según el daño:
                        @foreach (\App\Enums\SeveridadDano::cases() as $s){{ $loop->first ? '' : ', ' }}{{ strtolower(str_replace('_', ' ', $s->value)) }} {{ (int) round($s->porcentaje() * 100) }} %@endforeach.
                        Si supera el depósito, la diferencia queda como deuda.
                    </p>
                </details>
                <details>
                    <summary>¿Puedo cancelar?</summary>
                    <p>Sí, antes de recoger. Con {{ $horas }} horas o más de anticipación se devuelve todo; con menos, el {{ $tardio }} % del alquiler. El depósito siempre se devuelve completo.</p>
                </details>
                <details>
                    <summary>¿Por cuántos días puedo alquilar?</summary>
                    <p>De 1 a {{ config('alquiler.max_dias_alquiler') }} días por reserva.</p>
                </details>
            </div>
        </div>
    </section>

    @unless ($esPersonal)
        <section class="pub-seccion">
            <div class="pub-ancho">
                <div class="banner">
                    <div>
                        <h2>¿Ya sabes qué necesitas?</h2>
                        <p>{{ auth()->check() ? 'Elige tus equipos y tus fechas.' : 'Crea tu cuenta y haz tu primera reserva.' }}</p>
                    </div>
                    <a href="{{ auth()->check() ? route('reservas.create') : route('registro') }}" class="boton">{{ auth()->check() ? 'Reservar equipos' : 'Crear cuenta' }} <x-icono nombre="flecha" tam="18" /></a>
                </div>
            </div>
        </section>
    @endunless
@endsection
