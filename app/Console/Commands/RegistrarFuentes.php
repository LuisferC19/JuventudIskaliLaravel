<?php

namespace App\Console\Commands;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class RegistrarFuentes extends Command
{
    protected $signature = 'iskali:fuentes';

    protected $description = 'Registra las tipografías de Iskali para la generación de PDF.';

    public function handle(): int
    {
        $fontDirectory = resource_path('fonts');
        $families = [
            ['Poppins', 400, 'Poppins-Regular.ttf'],
            ['Poppins', 500, 'Poppins-Medium.ttf'],
            ['Poppins', 600, 'Poppins-SemiBold.ttf'],
            ['Poppins', 700, 'Poppins-Bold.ttf'],
            ['Fredoka', 400, 'Fredoka-Medium.ttf'],
            ['Fredoka', 700, 'Fredoka-Bold.ttf'],
            ['Dancing Script', 400, 'DancingScript-SemiBold.ttf'],
            ['Dancing Script', 700, 'DancingScript-Bold.ttf'],
        ];

        foreach ($families as [$family, $weight, $file]) {
            $path = $fontDirectory.DIRECTORY_SEPARATOR.$file;
            if (! is_file($path)) {
                $this->error("No se encontró la fuente requerida: {$path}");

                return self::FAILURE;
            }
        }

        File::ensureDirectoryExists(config('dompdf.options.font_dir'));
        File::ensureDirectoryExists(config('dompdf.options.font_cache'));
        File::ensureDirectoryExists(config('dompdf.options.temp_dir'));

        $metrics = Pdf::loadHTML('')->getDomPDF()->getFontMetrics();
        foreach ($families as [$family, $weight, $file]) {
            $metrics->registerFont(
                ['family' => $family, 'weight' => $weight, 'style' => 'normal'],
                $fontDirectory.DIRECTORY_SEPARATOR.$file
            );
        }

        $this->info('Tipografías de Iskali registradas correctamente.');

        return self::SUCCESS;
    }
}
