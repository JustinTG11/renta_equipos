<?php

namespace App\Enums;

enum MetodoPago: string
{
    case TARJETA = 'TARJETA';
    case YAPE = 'YAPE';
    case PLIN = 'PLIN';
    case EFECTIVO = 'EFECTIVO';
    case TRANSFERENCIA = 'TRANSFERENCIA';
}
