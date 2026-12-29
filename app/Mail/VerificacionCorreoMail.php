<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VerificacionCorreoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $nombre,
        public readonly string $codigo
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Confirma tu correo | Juventud Iskali');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.verificacion-correo',
            with: [
                'nombre' => $this->nombre,
                'codigo' => $this->codigo,
            ]
        );
    }
}
