@extends('layouts.publico')
@section('titulo', 'Verificar '.$c->codigo())

@section('contenido')
    @php($valido = $c->esIntegro())
    <div class="pub-ancho verificar">
        <div class="tarjeta">
            <span class="chip-icono {{ $valido ? 'verde' : 'rojo' }}"><x-icono :nombre="$valido ? 'check' : 'alerta'" tam="26" /></span>
            <h1>{{ $valido ? 'El comprobante coincide con nuestro registro' : 'Los datos de este comprobante fueron alterados' }}</h1>
            <p class="suave">Compara estos datos con los del PDF.</p>
            <dl class="datos">
                <dt>Emisor</dt><dd>{{ $empresaActual->nombre }} · RUC {{ $empresaActual->ruc }}</dd>
                <dt>Tipo</dt><dd>{{ $c->tipo->etiqueta() }}</dd>
                <dt>Número</dt><dd class="sin-corte">{{ $c->codigo() }}</dd>
                @if ($c->referencia)<dt>Modifica a</dt><dd>{{ $c->referencia->codigo() }}</dd>@endif
                <dt>Fecha</dt><dd>{{ $c->emitido_en->format('d/m/Y H:i') }}</dd>
                <dt>{{ $c->tipoDocumento() }} del cliente</dt><dd>{{ str_repeat('•', strlen($c->receptor_documento) - 3).substr($c->receptor_documento, -3) }}</dd>
                <dt>IVA</dt><dd>$ {{ number_format((float) $c->iva, 2) }}</dd>
                <dt class="total">Total</dt><dd class="total">$ {{ number_format((float) $c->total, 2) }}</dd>
            </dl>
            <p class="clave-acceso"><small>Clave de acceso</small>{{ $c->clave_acceso }}</p>
            <div class="aviso info"><x-icono nombre="alerta" /> <div>Emitido en <strong>ambiente de pruebas</strong>, sin validez tributaria.</div></div>
        </div>
    </div>
@endsection
