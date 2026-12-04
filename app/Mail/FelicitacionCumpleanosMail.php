<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class FelicitacionCumpleanosMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $nombre,
        private readonly string $pdf
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '¡Feliz cumpleaños! | Juventud Iskali');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.cumpleanos',
            with: ['nombre' => $this->nombre]
        );
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(fn (): string => $this->pdf, 'tarjeta-cumpleanos.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
