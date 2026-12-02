<?php

namespace App\Console\Commands;

use App\Services\RespaldoService;
use Illuminate\Console\Command;

class PurgarRespaldos extends Command
{
    protected $signature = 'iskali:respaldos-purgar';

    protected $description = 'Elimina los respaldos semanales vencidos según la política de retención.';

    public function handle(RespaldoService $respaldos): int
    {
        $dias = (int) config('iskali.respaldos.retencion_dias', 365);
        $eliminados = $respaldos->purgar($dias);
        $this->info("Respaldos semanales purgados: {$eliminados}.");

        return self::SUCCESS;
    }
}
