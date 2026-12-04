<?php

namespace App\Enums;

/**
 * Máquina de estados de la reserva (sección 3.1 de los requerimientos).
 */
enum EstadoReserva: string
{
    case PENDIENTE_PAGO = 'PENDIENTE_PAGO';
    case CONFIRMADA = 'CONFIRMADA';
    case EN_CURSO = 'EN_CURSO';
    case RETRASADA = 'RETRASADA';
    case DEVUELTA = 'DEVUELTA';
    case CERRADA = 'CERRADA';
    case CANCELADA = 'CANCELADA';
    case EXPIRADA = 'EXPIRADA';

    /** Texto para mostrar en pantalla. */
    public function etiqueta(): string
    {
        return match ($this) {
            self::PENDIENTE_PAGO => 'Pendiente de pago',
            self::CONFIRMADA => 'Confirmada',
            self::EN_CURSO => 'En curso',
            self::RETRASADA => 'Retrasada',
            self::DEVUELTA => 'Devuelta',
            self::CERRADA => 'Cerrada',
            self::CANCELADA => 'Cancelada',
            self::EXPIRADA => 'Expirada',
        };
    }

    /** Color de la etiqueta en pantalla (clase CSS). */
    public function color(): string
    {
        return match ($this) {
            self::PENDIENTE_PAGO => 'amarillo',
            self::CONFIRMADA => 'azul',
            self::EN_CURSO => 'morado',
            self::RETRASADA => 'rojo',
            self::DEVUELTA => 'naranja',
            self::CERRADA => 'verde',
            self::CANCELADA, self::EXPIRADA => 'gris',
        };
    }

    /** @return list<self> Estados a los que se puede pasar desde este. */
    public function transicionesPermitidas(): array
    {
        return match ($this) {
            self::PENDIENTE_PAGO => [self::CONFIRMADA, self::CANCELADA, self::EXPIRADA],
            self::CONFIRMADA => [self::EN_CURSO, self::CANCELADA],
            self::EN_CURSO => [self::RETRASADA, self::DEVUELTA],
            self::RETRASADA => [self::DEVUELTA],
            self::DEVUELTA => [self::CERRADA],
            self::CERRADA, self::CANCELADA, self::EXPIRADA => [],
        };
    }

    public function puedePasarA(self $nuevo): bool
    {
        return in_array($nuevo, $this->transicionesPermitidas(), true);
    }

    /** RN-01: estados que ocupan el equipo en el calendario. */
    public static function activos(): array
    {
        return [self::PENDIENTE_PAGO, self::CONFIRMADA, self::EN_CURSO, self::RETRASADA];
    }

    public static function valoresActivos(): array
    {
        return array_map(fn (self $e) => $e->value, self::activos());
    }
}
