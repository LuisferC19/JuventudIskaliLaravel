<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RecuperacionPasswordMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $nombre,
        public readonly string $token
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Restablece tu contraseña | Juventud Iskali');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.recuperacion',
            with: [
                'nombre' => $this->nombre,
                'url' => route('recuperar_password.reset', $this->token),
            ]
        );
    }
}
