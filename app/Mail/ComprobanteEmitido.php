<?php

namespace App\Mail;

use App\Models\Comprobante;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** RF-46: correo con el comprobante simulado en PDF. */
class ComprobanteEmitido extends Mailable
{
    public function __construct(public readonly Comprobante $comprobante, private readonly string $pdf) {}

    public function envelope(): Envelope
    {
        $empresa = $this->comprobante->empresa;

        // RF-49: el correo sale con el nombre de la empresa que emitió el comprobante.
        return new Envelope(
            from: new Address((string) config('mail.from.address'), $empresa->nombre),
            subject: "Tu {$this->nombre()} {$this->comprobante->codigo()} - {$empresa->nombre}",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'correos.comprobante', with: [
            'c' => $this->comprobante,
            'reserva' => $this->comprobante->reserva,
            'empresa' => $this->comprobante->empresa,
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
