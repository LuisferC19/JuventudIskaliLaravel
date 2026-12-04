<?php

namespace App\Console\Commands;

use App\Services\NotificacionService;
use App\Services\RespaldoService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class GenerarRespaldo extends Command
{
    protected $signature = 'iskali:respaldo {tipo=semanal}';

    protected $description = 'Genera un respaldo manual, semanal o maestro de la base de datos.';

    public function handle(RespaldoService $respaldos, NotificacionService $notificaciones): int
    {
        $tipo = (string) $this->argument('tipo');
        if (! in_array($tipo, ['semanal', 'maestro', 'manual'], true)) {
            $this->error('El tipo debe ser semanal, maestro o manual.');

            return self::INVALID;
        }

        try {
            $respaldo = $respaldos->generar($tipo);
        } catch (Throwable $exception) {
            if ($tipo !== 'manual') {
                Log::error('Falló el respaldo automático.', [
                    'tipo' => $tipo,
                    'exception' => $exception,
                ]);
                $superadmins = DB::table('usuarios as u')
                    ->join('roles as r', 'r.id_rol', '=', 'u.id_rol')
                    ->where('u.estatus', 'ACTIVO')
                    ->where('r.slug', 'superadmin')
                    ->pluck('u.id_usuario');
                $notificaciones->notificarUsuarios(
                    $superadmins,
                    'respaldo',
                    'Falló el respaldo automático',
                    "No se pudo generar el respaldo {$tipo}. Revisa el registro de la aplicación."
                );
            }
            $this->error('No se pudo generar el respaldo: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Respaldo generado: '.$respaldo['archivo'].' ('.$respaldo['bytes'].' bytes).');

        return self::SUCCESS;
    }
}
