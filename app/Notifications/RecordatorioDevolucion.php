<?php

namespace App\Notifications;

use App\Models\Reserva;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** RF-31: aviso un día antes de la fecha de devolución. */
class RecordatorioDevolucion extends Notification
{
    use Queueable;

    public function __construct(private readonly Reserva $reserva) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $equipos = $this->reserva->items->map(fn ($i) => $i->equipo->nombre)->join(', ');

        return (new MailMessage)
            ->subject("Recordatorio: devuelve tus equipos mañana ({$this->reserva->codigo})")
            ->greeting("Hola, {$notifiable->name}")
            ->line("Te recordamos que mañana {$this->reserva->fecha_fin->format('d/m/Y')} vence tu alquiler.")
            ->line("Equipos: {$equipos}.")
            ->line('Si los devuelves tarde se cobra una multa de 1.5 veces la tarifa diaria por cada día de atraso.')
            ->action('Ver mi reserva', $this->reserva->empresa->url('reservas.show', ['reserva' => $this->reserva]))
            ->salutation("Equipo de {$this->reserva->empresa->nombre}");
    }
}
