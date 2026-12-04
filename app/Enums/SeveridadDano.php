<?php

namespace App\Enums;

enum SeveridadDano: string
{
    case LEVE = 'LEVE';
    case MODERADO = 'MODERADO';
    case GRAVE = 'GRAVE';
    case PERDIDA_TOTAL = 'PERDIDA_TOTAL';

    /** RN-06: porcentaje del valor de reposición que se cobra. */
    public function porcentaje(): float
    {
        return match ($this) {
            self::LEVE => 0.10,
            self::MODERADO => 0.30,
            self::GRAVE => 0.60,
            self::PERDIDA_TOTAL => 1.00,
        };
    }

    /** RF-25: estado en que queda el equipo después del daño. */
    public function estadoEquipoResultante(): EstadoEquipo
    {
        return match ($this) {
            self::LEVE => EstadoEquipo::DISPONIBLE,
            self::MODERADO, self::GRAVE => EstadoEquipo::EN_MANTENIMIENTO,
            self::PERDIDA_TOTAL => EstadoEquipo::DADO_DE_BAJA,
        };
    }
}
