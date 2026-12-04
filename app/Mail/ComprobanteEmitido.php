<?php

namespace App\Mail;

use App\Models\Comprobante;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** RF-46: correo con el comprobante simulado en PDF. */
class ComprobanteEmitido extends Mailable
{
    public function __construct(public readonly Comprobante $comprobante, private readonly string $pdf) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Tu {$this->nombre()} {$this->comprobante->codigo()} (simulación) - RentaEquipos");
    }

    public function content(): Content
    {
        return new Content(view: 'correos.comprobante', with: [
            'c' => $this->comprobante,
            'reserva' => $this->comprobante->reserva,
            'nombre' => $this->nombre(),
        ]);
    }

    /** @return list<Attachment> */
    public function attachments(): array
    {
        return [Attachment::fromData(fn () => $this->pdf, $this->comprobante->archivo())->withMime('application/pdf')];
    }

    private function nombre(): string
    {
        return mb_strtolower($this->comprobante->tipo->etiqueta());
    }
}
