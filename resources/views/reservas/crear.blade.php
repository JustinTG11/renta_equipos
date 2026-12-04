@extends('layouts.app')
@section('titulo', 'Nueva reserva')

@section('contenido')
    <form method="POST" action="{{ route('reservas.store') }}" class="dos-columnas" id="form-reserva"
          data-dias-descuento="{{ config('alquiler.dias_para_descuento') }}"
          data-porcentaje="{{ (int) round(config('alquiler.porcentaje_descuento') * 100) }}"
          data-max-dias="{{ config('alquiler.max_dias_alquiler') }}">
        @csrf
        <div class="tarjeta">
            <h2 class="con-icono"><span class="paso">1</span> Elige los equipos</h2>
            @php($elegidos = old('equipos', $seleccionados))
            <div class="cuadricula" style="grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 10px">
                @foreach ($equipos as $e)
                    @php($estilo = $e->categoria->estilo())
                    <label class="opcion-equipo cat-{{ $estilo['color'] }}">
                        <input type="checkbox" name="equipos[]" value="{{ $e->id }}" data-tarifa="{{ $e->tarifa_diaria }}" data-deposito="{{ $e->monto_deposito }}" @checked(in_array($e->id, array_map('intval', (array) $elegidos)))>
                        @include('partials.miniatura-equipo', ['equipo' => $e, 'tam' => 52])
                        <span>
                            <strong>{{ $e->nombre }}</strong><br>
                            <small>{{ $e->categoria->nombre }} · $ {{ number_format((float) $e->tarifa_diaria, 2) }}/día · depósito $ {{ number_format((float) $e->monto_deposito, 2) }}</small>
                        </span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="tarjeta">
            <h2 class="con-icono"><span class="paso">2</span> Elige las fechas</h2>
            <div class="campo">
                <label for="fecha_inicio">Retiro</label>
                <input type="date" id="fecha_inicio" name="fecha_inicio" value="{{ old('fecha_inicio', $desde) }}" min="{{ today()->toDateString() }}" required>
            </div>
            <div class="campo">
                <label for="fecha_fin">Devolución</label>
                <input type="date" id="fecha_fin" name="fecha_fin" value="{{ old('fecha_fin', $hasta) }}" required>
            </div>
            <div class="aviso info" style="margin-bottom: 16px">
                <x-icono nombre="etiqueta" />
                <ul style="margin: 0; padding-left: 16px">
                    <li>Desde 7 días tienes <strong>15 % de descuento</strong>.</li>
                    <li>El depósito se devuelve al final si no hay multas ni daños.</li>
                    <li>Tienes <strong>{{ config('alquiler.plazo_pago_minutos') }} minutos</strong> para pagar.</li>
                </ul>
            </div>
            {{-- Estimación en el navegador; el monto que se cobra lo calcula ReservaService --}}
            <div id="resumen-reserva" aria-live="polite" style="margin-bottom: 16px" hidden>
                <p class="suave" id="resumen-mensaje" style="margin: 0"></p>
                <div id="resumen-montos" hidden>
                    <dl class="datos">
                        <dt>Equipos</dt><dd data-monto="equipos"></dd>
                        <dt>Días</dt><dd data-monto="dias"></dd>
                        <dt>Subtotal</dt><dd data-monto="subtotal"></dd>
                        <dt data-descuento>Descuento ({{ (int) round(config('alquiler.porcentaje_descuento') * 100) }} %)</dt><dd data-descuento data-monto="descuento" class="texto-verde"></dd>
                        <dt>Depósito</dt><dd data-monto="deposito"></dd>
                        <dt class="total">Total a pagar</dt><dd class="total" data-monto="total" style="white-space: nowrap"></dd>
                    </dl>
                </div>
            </div>
            <button type="submit" class="boton ancho"><x-icono nombre="check" tam="18" /> Crear reserva</button>
        </div>
    </form>

    <script>
        (() => {
            const form = document.getElementById('form-reserva');
            const inicio = form.elements.fecha_inicio;
            const fin = form.elements.fecha_fin;
            const mensaje = document.getElementById('resumen-mensaje');
            const montos = document.getElementById('resumen-montos');
            const { diasDescuento, porcentaje, maxDias } = form.dataset;
            const DIA = 86400000;

            // Se calcula en céntimos para no perder decimales.
            const centimos = (texto) => Math.round(Number(texto) * 100);
            const dolares = (c) => '$ ' + (c / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            const poner = (nombre, valor) => { montos.querySelector('[data-monto="' + nombre + '"]').textContent = valor; };

            function actualizar() {
                if (inicio.value) {
                    fin.min = new Date(inicio.valueAsNumber + DIA).toISOString().slice(0, 10);
                }

                const elegidos = [...form.querySelectorAll('input[name="equipos[]"]:checked')];
                const dias = Math.round((fin.valueAsNumber - inicio.valueAsNumber) / DIA);

                let aviso = '';
                if (!elegidos.length) aviso = 'Elige al menos un equipo para ver el total.';
                else if (!inicio.value || !fin.value) aviso = 'Elige las fechas para ver el total.';
                else if (dias < 1) aviso = 'La devolución debe ser después del retiro.';
                else if (dias > Number(maxDias)) aviso = 'El alquiler puede durar como máximo ' + maxDias + ' días.';

                mensaje.textContent = aviso;
                mensaje.hidden = !aviso;
                montos.hidden = !!aviso;
                if (aviso) return;

                const sumar = (campo) => elegidos.reduce((total, e) => total + centimos(e.dataset[campo]), 0);
                const subtotal = sumar('tarifa') * dias;
                const descuento = dias >= Number(diasDescuento) ? Math.round(subtotal * Number(porcentaje) / 100) : 0;
                const deposito = sumar('deposito');

                poner('equipos', elegidos.length);
                poner('dias', dias);
                poner('subtotal', dolares(subtotal));
                poner('descuento', '− ' + dolares(descuento));
                poner('deposito', dolares(deposito));
                poner('total', dolares(subtotal - descuento + deposito));
                montos.querySelectorAll('[data-descuento]').forEach((e) => { e.hidden = !descuento; });
            }

            document.getElementById('resumen-reserva').hidden = false;
            form.addEventListener('input', actualizar);
            window.addEventListener('pageshow', actualizar); // también al volver con "Atrás"
            actualizar();
        })();
    </script>
@endsection
