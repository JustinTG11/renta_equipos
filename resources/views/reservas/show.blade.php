@extends('layouts.app')
@php($u = auth()->user())
@php($esCliente = $u->rol->value === 'cliente')
@php($estado = $reserva->estado->value)
@section('titulo', 'Reserva '.$reserva->codigo)
@section('subtitulo', $reserva->fecha_inicio->format('d/m/Y').' → '.$reserva->fecha_fin->format('d/m/Y').' · '.$reserva->dias.' día(s)')
@section('acciones')
    <span class="etiqueta grande {{ $reserva->estado->color() }}">{{ $reserva->estado->etiqueta() }}</span>
@endsection

@section('contenido')
    @include('partials.progreso', ['reserva' => $reserva])

    <div class="dos-columnas">
        <div>
            {{-- Equipos --}}
            <div class="tarjeta sin-padding">
                <h2 class="con-icono"><x-icono nombre="caja" /> Equipos</h2>
                <div class="tabla-scroll">
                    <table>
                        <thead>
                            <tr><th>Equipo</th><th class="numero">Tarifa</th><th class="numero">Subtotal</th><th class="numero">Multa</th><th class="numero">Daños</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($reserva->items as $item)
                                <tr>
                                    <td>
                                        <div class="persona">
                                            @include('partials.miniatura-equipo', ['equipo' => $item->equipo, 'tam' => 48])
                                            <div><strong>{{ $item->equipo->nombre }}</strong><br><small>Serie {{ $item->equipo->numero_serie }}</small></div>
                                        </div>
                                        @if ($item->inspeccion)
                                            <br><small>
                                                Inspección: {{ $item->inspeccion->estado_general === 'BUENO' ? 'sin daños' : 'con daños' }}
                                                @foreach ($item->inspeccion->danos as $d)
                                                    · {{ $d->descripcion }} ({{ ucfirst(strtolower(str_replace('_', ' ', $d->severidad->value))) }})
                                                @endforeach
                                            </small>
                                        @endif
                                    </td>
                                    <td class="numero">$ {{ number_format((float) $item->tarifa_aplicada, 2) }}</td>
                                    <td class="numero">$ {{ number_format((float) $item->subtotal, 2) }}</td>
                                    <td class="numero">$ {{ number_format((float) $item->multa, 2) }}</td>
                                    <td class="numero">$ {{ number_format((float) $item->costo_danos, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Pagos --}}
            <div class="tarjeta sin-padding">
                <h2 class="con-icono"><x-icono nombre="dinero" /> Movimientos de dinero</h2>
                @if ($reserva->pagos->isEmpty())
                    <div class="vacio"><x-icono nombre="tarjeta" tam="36" />Todavía no hay pagos.</div>
                @else
                    <div class="tabla-scroll">
                        <table>
                            <thead><tr><th>Fecha</th><th>Tipo</th><th>Método / detalle</th><th class="numero">Monto</th></tr></thead>
                            <tbody>
                                @foreach ($reserva->pagos as $p)
                                    <tr>
                                        <td>{{ $p->created_at->format('d/m/Y H:i') }}</td>
                                        <td>{{ $p->tipo->etiqueta() }}</td>
                                        <td>{{ $p->metodo?->value ?? $p->referencia }}</td>
                                        <td class="numero {{ $p->tipo->value === 'REEMBOLSO' ? 'texto-verde' : '' }}">
                                            {{ $p->tipo->value === 'REEMBOLSO' ? '+ ' : '' }}$ {{ number_format((float) $p->monto, 2) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Historial --}}
            <div class="tarjeta">
                <h2 class="con-icono"><x-icono nombre="reloj" /> Historial de estados</h2>
                <ul class="historial">
                    @foreach ($reserva->historial as $h)
                        <li>
                            <strong>{{ $h->estado_nuevo->etiqueta() }}</strong> · {{ $h->motivo }}<br>
                            <small>{{ $h->created_at->format('d/m/Y H:i') }} · {{ $h->usuario?->name ?? 'Sistema (automático)' }}</small>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div>
            {{-- Resumen --}}
            <div class="tarjeta">
                <h2 class="con-icono"><x-icono nombre="etiqueta" /> Resumen</h2>
                <dl class="datos">
                    @if (! $esCliente)<dt>Cliente</dt><dd>{{ $reserva->cliente->name }}</dd>@endif
                    <dt>Retiro</dt><dd>{{ $reserva->fecha_inicio->format('d/m/Y') }}</dd>
                    <dt>Devolución</dt><dd>{{ $reserva->fecha_fin->format('d/m/Y') }}</dd>
                    <dt>Días</dt><dd>{{ $reserva->dias }}</dd>
                    <dt>Subtotal</dt><dd>$ {{ number_format((float) $reserva->subtotal, 2) }}</dd>
                    @if ((float) $reserva->descuento > 0)
                        <dt>Descuento (15 %)</dt><dd class="texto-verde">− $ {{ number_format((float) $reserva->descuento, 2) }}</dd>
                    @endif
                    <dt>Alquiler</dt><dd>$ {{ number_format((float) $reserva->total_alquiler, 2) }}</dd>
                    <dt>Depósito</dt><dd>$ {{ number_format((float) $reserva->total_deposito, 2) }}</dd>
                    <dt class="total">Total a pagar</dt><dd class="total">$ {{ number_format($reserva->totalAPagar(), 2) }}</dd>
                </dl>

                @if (in_array($estado, ['DEVUELTA', 'CERRADA']))
                    <h2 class="con-icono" style="margin-top: 24px"><x-icono nombre="escudo" /> Liquidación</h2>
                    <dl class="datos">
                        <dt>Depósito</dt><dd>$ {{ number_format((float) $reserva->total_deposito, 2) }}</dd>
                        <dt>Multa ({{ $reserva->dias_atraso }} día/s de atraso)</dt><dd class="texto-rojo">− $ {{ number_format((float) $reserva->multa_retraso, 2) }}</dd>
                        <dt>Daños</dt><dd class="texto-rojo">− $ {{ number_format((float) $reserva->costo_danos, 2) }}</dd>
                        @if ($estado === 'CERRADA')
                            @if ((float) $reserva->monto_deuda > 0)
                                <dt class="total">Deuda del cliente</dt><dd class="total texto-rojo">$ {{ number_format((float) $reserva->monto_deuda, 2) }}</dd>
                            @else
                                <dt class="total">Reembolso</dt><dd class="total texto-verde">$ {{ number_format((float) $reserva->monto_reembolso, 2) }}</dd>
                            @endif
                        @endif
                    </dl>
                @elseif ($estado === 'CANCELADA')
                    <div class="aviso info" style="margin-top: 16px"><x-icono nombre="devolver" /> Reembolsado: $ {{ number_format((float) $reserva->monto_reembolso, 2) }}</div>
                @endif

                @if ($reserva->tieneComprobante())
                    <a href="{{ route('reservas.comprobante', $reserva) }}" class="boton secundario ancho" style="margin-top: 20px"><x-icono nombre="etiqueta" tam="18" /> Descargar resumen</a>
                @endif
            </div>

            {{-- Comprobantes electrónicos simulados --}}
            @if ($reserva->comprobantes->isNotEmpty())
                <div class="tarjeta">
                    <h2 class="con-icono"><x-icono nombre="dinero" /> Facturación electrónica</h2>
                    <p class="suave" style="margin-top: 0">Ambiente de pruebas, sin validez tributaria.</p>
                    @foreach ($reserva->comprobantes as $c)
                        <div class="comprobante">
                            <div class="comprobante-fila">
                                <div><strong>{{ $c->tipo->etiqueta() }}</strong><br><small>{{ $c->codigo() }}</small></div>
                                <strong class="sin-corte">$ {{ number_format((float) $c->total, 2) }}</strong>
                            </div>
                            <span class="etiqueta {{ $c->correo_estado->color() }}">{{ $c->correo_estado->etiqueta() }}</span>
                            <small>{{ $reserva->cliente->email }}</small>
                            <div class="botones">
                                <a href="{{ route('comprobantes.pdf', $c) }}" class="boton chico" aria-label="Descargar {{ $c->codigo() }} en PDF">Descargar PDF</a>
                                <form method="POST" action="{{ route('comprobantes.enviar', $c) }}">
                                    @csrf
                                    <button type="submit" class="boton chico secundario" aria-label="Enviar {{ $c->codigo() }} por correo">Enviar al correo</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Acciones --}}
            <div class="tarjeta">
                <h2 class="con-icono"><x-icono nombre="rayo" /> Acciones</h2>

                @if ($estado === 'PENDIENTE_PAGO' && $esCliente)
                    <p class="suave">Paga antes de las <strong>{{ $reserva->expira_en->format('H:i') }}</strong> o la reserva expirará.</p>
                    <form method="POST" action="{{ route('reservas.pagar', $reserva) }}">
                        @csrf
                        <div class="campo">
                            <label for="metodo">Método de pago</label>
                            <select id="metodo" name="metodo">
                                @foreach ($metodos as $m)
                                    <option value="{{ $m->value }}" @selected(old('metodo') === $m->value)>{{ ucfirst(strtolower($m->value)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="campo">
                            <label for="referencia">N.º de operación (opcional)</label>
                            <input type="text" id="referencia" name="referencia" maxlength="60" value="{{ old('referencia') }}">
                        </div>
                        <fieldset class="tipo-comprobante">
                            <legend>Factura con</legend>
                            @foreach (['CEDULA' => ['Cédula', 'A tu nombre'], 'RUC' => ['RUC', 'De una empresa']] as $valor => [$texto, $ayuda])
                                <label><input type="radio" name="factura_con" value="{{ $valor }}" @checked(old('factura_con', 'CEDULA') === $valor)> <span><strong>{{ $texto }}</strong><small>{{ $ayuda }}</small></span></label>
                            @endforeach
                        </fieldset>
                        <div class="datos-factura">
                            <div class="campo">
                                <label for="ruc">RUC</label>
                                <input type="text" id="ruc" name="ruc" inputmode="numeric" maxlength="13" value="{{ old('ruc') }}" placeholder="13 números">
                            </div>
                            <div class="campo">
                                <label for="razon_social">Razón social</label>
                                <input type="text" id="razon_social" name="razon_social" maxlength="150" value="{{ old('razon_social') }}">
                            </div>
                        </div>
                        <button type="submit" class="boton exito ancho"><x-icono nombre="tarjeta" tam="18" /> Pagar $ {{ number_format($reserva->totalAPagar(), 2) }}</button>
                    </form>
                @endif

                @if ($estado === 'CONFIRMADA' && $u->esPersonal())
                    @if (today()->lt($reserva->fecha_inicio))
                        <p class="suave">Se podrá entregar desde el {{ $reserva->fecha_inicio->format('d/m/Y') }}.</p>
                    @else
                        <form method="POST" action="{{ route('operaciones.entregar', $reserva) }}">
                            @csrf
                            <button type="submit" class="boton azul ancho"><x-icono nombre="camion" tam="18" /> Entregar equipos</button>
                        </form>
                    @endif
                @endif

                @if (in_array($estado, ['EN_CURSO', 'RETRASADA']) && $u->esPersonal())
                    <form method="POST" action="{{ route('operaciones.devolver', $reserva) }}">
                        @csrf
                        <button type="submit" class="boton ancho"><x-icono nombre="devolver" tam="18" /> Registrar devolución</button>
                    </form>
                @endif

                @if ($estado === 'DEVUELTA' && $u->esPersonal())
                    <a href="{{ route('operaciones.inspeccion', $reserva) }}" class="boton naranja ancho"><x-icono nombre="escudo" tam="18" /> Inspeccionar y liquidar</a>
                @endif

                @if (in_array($estado, ['PENDIENTE_PAGO', 'CONFIRMADA']) && ($esCliente || $u->rol->value === 'admin'))
                    <form method="POST" action="{{ route('reservas.cancelar', $reserva) }}" style="margin-top: 12px"
                          onsubmit="return confirm('¿Seguro que quieres cancelar la reserva {{ $reserva->codigo }}?')">
                        @csrf
                        @if ($estado === 'CONFIRMADA')
                            <p class="suave" style="margin-top: 0">Con 48 h o más de anticipación se devuelve todo; con menos, la mitad del alquiler. El depósito siempre se devuelve.</p>
                        @endif
                        <button type="submit" class="boton peligro ancho"><x-icono nombre="x" tam="18" /> Cancelar reserva</button>
                    </form>
                @endif

                @if (in_array($estado, ['CERRADA', 'CANCELADA', 'EXPIRADA']))
                    <p class="suave" style="margin: 0">Esta reserva ya terminó. No hay acciones pendientes.</p>
                @elseif ($esCliente && in_array($estado, ['EN_CURSO', 'RETRASADA', 'DEVUELTA']))
                    <p class="suave" style="margin: 0">El personal del almacén registrará la devolución y la inspección.</p>
                @endif
            </div>
        </div>
    </div>
@endsection
