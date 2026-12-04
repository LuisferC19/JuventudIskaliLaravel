<?php

namespace App\Console\Commands;

use App\Services\CumpleanosService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Throwable;

class ProcesarCumpleanos extends Command
{
    protected $signature = 'iskali:cumpleanos {--fecha=} {--simular}';

    protected $description = 'Envía las felicitaciones y tarjetas PDF de cumpleaños del día.';

    public function handle(CumpleanosService $cumpleanos): int
    {
        $fechaTexto = $this->option('fecha') ?: now()->toDateString();
        try {
            $fecha = Carbon::createFromFormat('!Y-m-d', $fechaTexto);
        } catch (Throwable) {
            $fecha = null;
        }
        if (! $fecha || $fecha->format('Y-m-d') !== $fechaTexto) {
            $this->error('La fecha debe tener el formato YYYY-MM-DD.');

            return self::INVALID;
        }

        $simular = (bool) $this->option('simular');
        $resultado = $cumpleanos->procesar($fecha, $simular);
        if ($simular) {
            foreach ($resultado['personas'] as $persona) {
                $this->line($persona['nombre'].' — '.$persona['sede']);
            }
            $this->info('Modo simulación: no se enviaron correos.');
        }
        $this->line('Felicitados: '.$resultado['felicitados']);
        $this->line('Omitidos por duplicado: '.$resultado['omitidos']);
        $this->line('Fallidos: '.$resultado['fallidos']);

        return $resultado['fallidos'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
