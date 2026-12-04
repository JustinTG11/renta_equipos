<?php

namespace App\Enums;

enum TipoPago: string
{
    case ALQUILER = 'ALQUILER';
    case DEPOSITO = 'DEPOSITO';
    case MULTA = 'MULTA';
    case DANO = 'DANO';
    case REEMBOLSO = 'REEMBOLSO';
    case PAGO_DEUDA = 'PAGO_DEUDA';

    public function etiqueta(): string
    {
        return match ($this) {
            self::ALQUILER => 'Alquiler',
            self::DEPOSITO => 'Depósito',
            self::MULTA => 'Multa por retraso',
            self::DANO => 'Daños',
            self::REEMBOLSO => 'Reembolso',
            self::PAGO_DEUDA => 'Pago de deuda',
        };
    }
}
