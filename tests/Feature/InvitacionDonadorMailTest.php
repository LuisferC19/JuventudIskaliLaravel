<?php

namespace Tests\Feature;

use Tests\TestCase;

class InvitacionDonadorMailTest extends TestCase
{
    public function test_correo_invitacion_renderiza_logo_y_enlace(): void
    {
        $html = view('emails.invitacion-donador', [
            'url_logo' => 'https://example.test/logo.png',
            'enlace' => 'https://example.test/invitacion/donador/token-123',
        ])->render();

        $this->assertStringContainsString('https://example.test/logo.png', $html);
        $this->assertStringContainsString('https://example.test/invitacion/donador/token-123', $html);
        $this->assertStringContainsString('Te invitamos a tu cuenta', $html);
    }

    public function test_correo_invitacion_escapa_valores(): void
    {
        $html = view('emails.invitacion-donador', [
            'url_logo' => 'https://example.test/logo.png?x="1"&y=2',
            'enlace' => 'https://example.test/invitacion/<script>',
        ])->render();

        $this->assertStringContainsString('&amp;', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }
}
