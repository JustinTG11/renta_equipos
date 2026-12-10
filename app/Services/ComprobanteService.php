<?php

namespace App\Services;

use App\Enums\EstadoCorreo;
use App\Enums\TipoComprobante;
use App\Mail\ComprobanteEmitido;
use App\Models\Comprobante;
use App\Models\Reserva;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Picqer\Barcode\BarcodeGeneratorSVG;
use Throwable;

/**
 * RF-45 y RF-46: facturación electrónica SIMULADA con el formato de Ecuador (no se envía nada al SRI) y envío por correo.
 * Solo se factura el alquiler; el depósito es una garantía y no lleva IVA (RN-14).
 */
class ComprobanteService
{
    /**
     * Factura con la cédula del cliente o, si da sus datos, con el RUC de una empresa.
     *
     * @param  array{ruc: string, razon_social: string}|null  $empresa
     */
    public function emitirPorPago(Reserva $reserva, ?array $empresa = null, ?CarbonInterface $fecha = null): Comprobante
    {
        return $this->emitir($reserva, TipoComprobante::FACTURA, (float) $reserva->total_alquiler, [
            'receptor_documento' => $empresa['ruc'] ?? $reserva->cliente->cedula,
            'receptor_nombre' => $empresa['razon_social'] ?? $reserva->cliente->name,
        ], $fecha);
    }

    /** Al cancelar: modifica la factura por la parte del alquiler que se devuelve. */
    public function emitirNotaCredito(Reserva $reserva, float $monto, ?CarbonInterface $fecha = null): ?Comprobante
    {
        $factura = $reserva->comprobantes()->where('tipo', TipoComprobante::FACTURA)->first();

        if (! $factura || $monto <= 0) {
            return null;
        }

        return $this->emitir($reserva, TipoComprobante::NOTA_CREDITO, $monto, [
            'referencia_id' => $factura->id,
            'receptor_documento' => $factura->receptor_documento,
            'receptor_nombre' => $factura->receptor_nombre,
        ], $fecha);
    }

    private function emitir(Reserva $reserva, TipoComprobante $tipo, float $total, array $datos, ?CarbonInterface $fecha): Comprobante
    {
        return DB::transaction(function () use ($reserva, $tipo, $total, $datos, $fecha) {
            // Los precios ya incluyen IVA: se separa el subtotal del impuesto.
            $subtotal = round($total / (1 + config('alquiler.iva')), 2);
            $fecha ??= now();

            $emisora = $reserva->empresa;

            // RF-49: cada empresa tiene su propia numeración. Se bloquea su fila para que dos pagos
            // al mismo tiempo no usen el mismo número.
            $secuencial = DB::table('secuenciales_comprobante')->where(['empresa_id' => $emisora->id, 'tipo' => $tipo->value]);
            DB::table('secuenciales_comprobante')->insertOrIgnore(['empresa_id' => $emisora->id, 'tipo' => $tipo->value, 'ultimo' => 0]);
            $numero = (clone $secuencial)->lockForUpdate()->value('ultimo') + 1;
            (clone $secuencial)->update(['ultimo' => $numero]);

            $comprobante = new Comprobante([
                ...$datos,
                'empresa_id' => $emisora->id,
                'reserva_id' => $reserva->id,
                'tipo' => $tipo,
                'serie' => config('alquiler.emisor.serie'),
                'numero' => $numero,
                'clave_acceso' => $this->claveAcceso($emisora->ruc, $tipo, $numero, $fecha),
                'subtotal' => $subtotal,
                'iva' => round($total - $subtotal, 2),
                'total' => $total,
                'token' => (string) Str::uuid(),
                'emitido_en' => $fecha,
                'correo_estado' => EstadoCorreo::NO_ENVIADO,
            ]);
            $comprobante->hash = $comprobante->calcularHash();
            $comprobante->save();

            return $comprobante;
        });
    }

    /** Clave de acceso de 49 dígitos, con la misma estructura que usa el SRI. */
    private function claveAcceso(string $ruc, TipoComprobante $tipo, int $numero, CarbonInterface $fecha): string
    {
        $clave = $fecha->format('dmY')
            .$tipo->codigoSri()
            .$ruc // RUC de la empresa que emite
            .'1' // ambiente: 1 = pruebas, 2 = producción
            .str_replace('-', '', config('alquiler.emisor.serie'))
            .str_pad((string) $numero, 9, '0', STR_PAD_LEFT)
            .str_pad((string) random_int(0, 99_999_999), 8, '0', STR_PAD_LEFT)
            .'1'; // emisión normal

        return $clave.self::digitoVerificador($clave);
    }

    /** Módulo 11: de derecha a izquierda se multiplica por 2, 3, 4, 5, 6, 7 y se repite. */
    public static function digitoVerificador(string $clave): int
    {
        $suma = 0;
        foreach (array_reverse(str_split($clave)) as $i => $digito) {
            $suma += (int) $digito * ($i % 6 + 2);
        }
        $digito = 11 - $suma % 11;

        return match ($digito) {
            11 => 0,
            10 => 1,
            default => $digito,
        };
    }

    /** Nunca lanza una excepción: si el correo falla, el pago ya hecho no se pierde. */
    public function enviar(Comprobante $comprobante): EstadoCorreo
    {
        $cliente = $comprobante->reserva->cliente;

        if ($cliente->tieneCorreoDePrueba() || config('mail.default') === 'log') {
            $estado = EstadoCorreo::SIMULADO;
        } else {
            try {
                Mail::to($cliente->email, $cliente->name)->send(new ComprobanteEmitido($comprobante, $this->pdf($comprobante)));
                $estado = EstadoCorreo::ENVIADO;
            } catch (Throwable $e) {
                report($e);
                $estado = EstadoCorreo::FALLIDO;
            }
        }

        $comprobante->update(['correo_estado' => $estado, 'correo_en' => now()]);

        return $estado;
    }

    /** Frase para mostrar después de emitir o reenviar. */
    public function mensaje(Comprobante $comprobante): string
    {
        $nombre = "{$comprobante->tipo->etiqueta()} {$comprobante->codigo()}";
        $correo = $comprobante->reserva->cliente->email;

        return match ($comprobante->correo_estado) {
            EstadoCorreo::ENVIADO => "{$nombre}: la enviamos a {$correo}.",
            EstadoCorreo::FALLIDO => "{$nombre}: no pudimos enviarla a {$correo}, pero puedes descargarla aquí.",
            EstadoCorreo::SIMULADO => "{$nombre}: ya puedes descargarla. El envío a {$correo} es simulado.",
            EstadoCorreo::NO_ENVIADO => "{$nombre}: ya puedes descargarla.",
        };
    }

    public function pdf(Comprobante $comprobante): string
    {
        $comprobante->load(['empresa', 'reserva.cliente', 'reserva.items.equipo', 'reserva.pagos', 'referencia']);

        return Pdf::loadView('pdf.comprobante-electronico', [
            'c' => $comprobante,
            'reserva' => $comprobante->reserva,
            'empresa' => $comprobante->empresa,
            'qr' => $this->qr(route('comprobantes.verificar', $comprobante->token)),
            'barras' => $this->codigoDeBarras($comprobante->clave_acceso),
            'lineas' => $this->lineas($comprobante),
        ])->setPaper('a4')->setOption('isFontSubsettingEnabled', true)->output();
    }

    /**
     * Detalle sin IVA. La última línea absorbe el redondeo para que la suma sea igual al subtotal.
     *
     * @return list<array{codigo: string, cantidad: int, descripcion: string, detalle: string, unitario: float, descuento: float, total: float}>
     */
    private function lineas(Comprobante $c): array
    {
        $reserva = $c->reserva;

        if ($c->esNota()) {
            return [[
                'codigo' => $reserva->codigo, 'cantidad' => 1, 'descripcion' => 'Devolución del alquiler por cancelación',
                'detalle' => $reserva->items->map(fn ($i) => $i->equipo->nombre)->join(', '),
                'unitario' => (float) $c->subtotal, 'descuento' => 0.0, 'total' => (float) $c->subtotal,
            ]];
        }

        $sinIva = 1 + config('alquiler.iva');
        $proporcion = (float) $reserva->total_alquiler / (float) $reserva->subtotal;
        $falta = (float) $c->subtotal;
        $lineas = [];

        foreach ($reserva->items as $n => $item) {
            $bruto = (float) $item->subtotal / $sinIva;
            $total = $n === $reserva->items->count() - 1 ? round($falta, 2) : round($bruto * $proporcion, 2);
            $falta -= $total;
            $lineas[] = [
                'codigo' => $item->equipo->numero_serie,
                'cantidad' => $reserva->dias,
                'descripcion' => "Alquiler de {$item->equipo->nombre}",
                'detalle' => "Días del {$reserva->fecha_inicio->format('d/m/Y')} al {$reserva->fecha_fin->format('d/m/Y')}",
                'unitario' => (float) $item->tarifa_aplicada / $sinIva,
                'descuento' => (float) $reserva->descuento > 0 ? round($bruto - $total, 2) : 0.0,
                'total' => $total,
            ];
        }

        return $lineas;
    }

    private function codigoDeBarras(string $clave): string
    {
        $generador = new BarcodeGeneratorSVG;

        return 'data:image/svg+xml;base64,'.base64_encode($generador->getBarcode($clave, $generador::TYPE_CODE_128, 1, 40));
    }

    /** Código QR como SVG: no necesita extensiones de imagen de PHP. */
    private function qr(string $texto): string
    {
        $matriz = Encoder::encode($texto, ErrorCorrectionLevel::M())->getMatrix();
        $lado = $matriz->getWidth() + 8; // 4 módulos de margen blanco por lado
        $cuadros = '';

        for ($y = 0; $y < $matriz->getHeight(); $y++) {
            for ($x = 0; $x < $matriz->getWidth(); $x++) {
                if ($matriz->get($x, $y) === 1) {
                    $cuadros .= sprintf('<rect x="%d" y="%d" width="1.02" height="1.02"/>', $x + 4, $y + 4);
                }
            }
        }

        return 'data:image/svg+xml;base64,'.base64_encode("<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"{$lado}\" height=\"{$lado}\" viewBox=\"0 0 {$lado} {$lado}\"><g fill=\"#000000\">{$cuadros}</g></svg>");
    }
}
