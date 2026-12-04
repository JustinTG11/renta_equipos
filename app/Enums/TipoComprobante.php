<?php

namespace App\Enums;

/** RF-45: comprobantes electrónicos simulados con el formato del SRI. */
enum TipoComprobante: string
{
    case FACTURA = 'FACTURA';
    case NOTA_CREDITO = 'NOTA_CREDITO';

    public function etiqueta(): string
    {
        return match ($this) {
            self::FACTURA => 'Factura',
            self::NOTA_CREDITO => 'Nota de crédito',
        };
    }

    /** Código del SRI: es parte de la clave de acceso. */
    public function codigoSri(): string
    {
        return match ($this) {
            self::FACTURA => '01',
            self::NOTA_CREDITO => '04',
        };
    }
}
