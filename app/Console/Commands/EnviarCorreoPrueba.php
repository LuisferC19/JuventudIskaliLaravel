<?php

namespace App\Console\Commands;

use App\Mail\CorreoPruebaMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EnviarCorreoPrueba extends Command
{
    protected $signature = 'iskali:correo-prueba {destino}';

    protected $description = 'Envía un correo de prueba para verificar la configuración de correo.';

    public function handle(): int
    {
        $destino = (string) $this->argument('destino');
        if (! filter_var($destino, FILTER_VALIDATE_EMAIL)) {
            $this->error('Indica una dirección de correo válida.');

            return self::INVALID;
        }

        try {
            Mail::to($destino)->send(new CorreoPruebaMail);
        } catch (Throwable $exception) {
            Log::error('Falló el envío del correo de prueba.', [
                'destino' => $destino,
                'exception' => $exception,
            ]);
            $this->error('No se pudo enviar el correo. Revisa la configuración y el registro de la aplicación.');

            return self::FAILURE;
        }

        $this->info('Correo de prueba enviado a '.$destino.'.');

        return self::SUCCESS;
    }
}
