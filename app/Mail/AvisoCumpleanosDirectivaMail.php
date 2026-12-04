<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AvisoCumpleanosDirectivaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly array $cumpleaneros,
        private readonly array $tarjetas
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Cumpleaños de hoy | Juventud Iskali');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.aviso_cumpleanos_directiva',
            with: ['cumpleaneros' => $this->cumpleaneros]
        );
    }

    public function attachments(): array
    {
        $attachments = [];
        foreach ($this->tarjetas as $tarjeta) {
            $attachments[] = Attachment::fromData(
                fn (): string => $tarjeta['pdf'],
                'tarjeta-cumpleanos-'.$tarjeta['id_voluntario'].'.pdf'
            )->withMime('application/pdf');
        }

        return $attachments;
    }
}
