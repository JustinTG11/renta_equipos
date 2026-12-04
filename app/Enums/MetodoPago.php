<?php

namespace App\Enums;

enum MetodoPago: string
{
    case TARJETA = 'TARJETA';
    case DEUNA = 'DEUNA';
    case PAYPHONE = 'PAYPHONE';
    case EFECTIVO = 'EFECTIVO';
    case TRANSFERENCIA = 'TRANSFERENCIA';

    /** Forma de pago con los códigos que usa el SRI en las facturas. */
    public function formaPagoSri(): string
    {
        return match ($this) {
            self::EFECTIVO => '01 - Sin utilización del sistema financiero',
            self::TARJETA => '19 - Tarjeta de crédito',
            default => '20 - Otros con utilización del sistema financiero',
        };
    }
}
