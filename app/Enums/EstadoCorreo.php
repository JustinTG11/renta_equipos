<?php

namespace App\Enums;

/** RF-46: qué pasó con el correo de un comprobante. */
enum EstadoCorreo: string
{
    case NO_ENVIADO = 'NO_ENVIADO';
    case ENVIADO = 'ENVIADO';
    case SIMULADO = 'SIMULADO'; // usuario de prueba (.test) o servidor sin correo configurado
    case FALLIDO = 'FALLIDO';

    public function etiqueta(): string
    {
        return match ($this) {
            self::NO_ENVIADO => 'Sin enviar',
            self::ENVIADO => 'Enviado por correo',
            self::SIMULADO => 'Envío simulado',
            self::FALLIDO => 'No se pudo enviar',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::ENVIADO => 'verde',
            self::FALLIDO => 'rojo',
            default => 'gris',
        };
    }
}
