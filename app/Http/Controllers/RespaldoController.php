<?php

namespace App\Http\Controllers;

use App\Exceptions\InvalidBackupException;
use App\Services\RespaldoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RespaldoController extends Controller
{
    public function __construct(private readonly RespaldoService $respaldos) {}

    public function index(): View
    {
        $historial = collect($this->respaldos->historial())->map(static function (array $row): object {
            $row['purgado'] = str_contains((string) ($row['observaciones'] ?? ''), 'PURGADO por retención');
            $row['descargable'] = ! $row['purgado']
                && preg_match('/^respaldo-(manual|semanal|maestro)-[0-9-]+\.sql\.gz$/', (string) $row['nombre_archivo']) === 1
                && Storage::disk('local')->exists('respaldos/'.$row['nombre_archivo']);

            return (object) $row;
        });

        return view('respaldos', [
            'historial' => $historial,
            'panelAutomaticos' => $this->respaldos->datosPanel(),
        ]);
    }

    public function generar(Request $request): BinaryFileResponse
    {
        $this->asegurarAcceso($request);
        $respaldo = $this->respaldos->generar('manual', (int) $request->user()->id_usuario);
        $this->notificarRespaldoCompletado($request, basename($respaldo['archivo']));

        return response()->download($respaldo['archivo'])->deleteFileAfterSend(false);
    }

    public function importar(Request $request): RedirectResponse
    {
        $this->asegurarAcceso($request);
        $request->validate(['backup_file' => ['required', 'file', 'max:204800']]);
        $file = $request->file('backup_file');
        $extension = strtolower($file->getClientOriginalExtension());
        if ($extension !== 'zip' && ! str_ends_with(strtolower($file->getClientOriginalName()), '.sql.gz')) {
            throw ValidationException::withMessages([
                'backup_file' => 'El respaldo debe ser un archivo .sql.gz o .zip válido.',
            ]);
        }

        try {
            $this->respaldos->importar($file, (int) $request->user()->id_usuario);
        } catch (InvalidBackupException $exception) {
            throw ValidationException::withMessages(['backup_file' => $exception->getMessage()]);
        }

        return redirect()->route('respaldos.index')->with('success', 'El respaldo se importó correctamente.');
    }

    public function descargar(Request $request, int $respaldo): BinaryFileResponse
    {
        $registro = DB::table('respaldos')->where('id', $respaldo)->first();
        abort_unless($registro, 404);
        $filename = (string) $registro->nombre_archivo;
        abort_unless(
            preg_match('/^respaldo-(manual|semanal|maestro)-[0-9-]+\.sql\.gz$/', $filename) === 1,
            404
        );
        abort_if(str_contains((string) $registro->observaciones, 'PURGADO por retención'), 404);

        $path = Storage::disk('local')->path('respaldos'.DIRECTORY_SEPARATOR.$filename);
        $directory = realpath(Storage::disk('local')->path('respaldos'));
        $realPath = realpath($path);
        abort_unless(
            $directory !== false
                && $realPath !== false
                && is_file($realPath)
                && str_starts_with(
                    strtolower(str_replace('\\', '/', $realPath)),
                    strtolower(rtrim(str_replace('\\', '/', $directory), '/').'/')
                ),
            404
        );

        return response()->download($realPath, $filename);
    }

    private function asegurarAcceso(Request $request): void
    {
        abort_unless($request->user()->tienePermiso('backups.manage'), 403);
    }

    private function notificarRespaldoCompletado(Request $request, string $archivo): void
    {
        try {
            DB::table('notificaciones')->insert([
                'id_usuario' => $request->user()->id_usuario,
                'tipo' => 'sistema',
                'canal' => 'web',
                'asunto' => 'Respaldo completado',
                'mensaje' => 'Se generó correctamente el archivo '.$archivo.'.',
            ]);
        } catch (\Throwable $error) {
            Log::error('No se pudo notificar el respaldo generado.', [
                'archivo' => $archivo,
                'id_usuario' => $request->user()->id_usuario,
                'error' => $error->getMessage(),
            ]);
        }
    }
}
