<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CorreoPruebaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Prueba de correo | Juventud Iskali');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.prueba',
            with: ['fecha' => now()->format('Y-m-d H:i:s')]
        );
    }
}
