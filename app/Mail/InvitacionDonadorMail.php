<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvitacionDonadorMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $enlace) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Te invitamos a tu cuenta de Juventud Iskali',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.invitacion-donador',
            with: [
                'enlace' => $this->enlace,
                'url_logo' => asset('img/Mascota_Iski_1.jpeg'),
            ],
        );
    }
}
