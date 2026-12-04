<?php

namespace App\Enums;

enum EstadoEquipo: string
{
    case DISPONIBLE = 'DISPONIBLE';
    case EN_MANTENIMIENTO = 'EN_MANTENIMIENTO';
    case DADO_DE_BAJA = 'DADO_DE_BAJA';

    public function etiqueta(): string
    {
        return match ($this) {
            self::DISPONIBLE => 'Disponible',
            self::EN_MANTENIMIENTO => 'En mantenimiento',
            self::DADO_DE_BAJA => 'Dado de baja',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::DISPONIBLE => 'verde',
            self::EN_MANTENIMIENTO => 'naranja',
            self::DADO_DE_BAJA => 'gris',
        };
    }
}
