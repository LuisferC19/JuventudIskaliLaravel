<?php

namespace App\Services;

use App\Contracts\InventarioServiceInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use LogicException;
use RuntimeException;

class DonacionWorkflowService
{
    public function crear(array $datos, int $idUsuario): int
    {
        return DB::transaction(function () use ($datos, $idUsuario): int {
            if (! empty($datos['id_donador'])) {
                $donador = DB::table('donadores')
                    ->where('id_donador', $datos['id_donador'])
                    ->where('activo', true)
                    ->lockForUpdate()
                    ->first();
                if (! $donador) {
                    throw new LogicException('El donador ya no está disponible.');
                }
            }
            if (! empty($datos['id_campana'])) {
                $campana = DB::table('campanas')
                    ->where('id_campana', $datos['id_campana'])
                    ->where('estado', 'activa')
                    ->lockForUpdate()
                    ->first();
                if (! $campana) {
                    throw new LogicException('La campaña ya no está disponible.');
                }
            }

            $primerId = null;
            $productos = $datos['productos'] ?? [[
                'producto' => $datos['producto'],
                'unidad_medida' => $datos['unidad_medida'],
                'cantidad' => $datos['cantidad'],
                'descripcion' => $datos['descripcion'] ?? null,
            ]];

            foreach ($productos as $producto) {
                $camposDonacion = [
                    'id_donador' => $datos['id_donador'] ?? null,
                    'id_campana' => $datos['id_campana'] ?? null,
                    'id_usuario_registrador' => $idUsuario,
                    'fecha_recepcion' => $datos['fecha_recepcion'],
                    'estado' => 'pendiente',
                    'evidencia_url' => $datos['evidencia_url'] ?? null,
                ];
                if (Schema::hasColumn('donaciones', 'id_punto')) {
                    $camposDonacion['id_punto'] = $datos['id_punto'] ?? null;
                }
                if (Schema::hasColumn('donaciones', 'motivo_rechazo')) {
                    $camposDonacion['motivo_rechazo'] = null;
                }
                $id = DB::table('donaciones')->insertGetId($camposDonacion, 'id_donacion');
                $primerId ??= (int) $id;

                $bien = $this->resolverTipoBien($producto['producto'], $producto['unidad_medida']);
                DB::table('donaciones_especie')->insert([
                    'id_donacion' => $id,
                    'id_tipo_bien' => $bien->id_tipo_bien,
                    'descripcion' => $producto['descripcion'] ?? null,
                    'cantidad' => $producto['cantidad'],
                    'unidad_medida' => $bien->unidad_medida,
                ]);
            }

            return (int) $primerId;
        }, 3);
    }

    public function actualizar(int $id, array $datos): void
    {
        DB::transaction(function () use ($id, $datos): void {
            $donacion = DB::table('donaciones')->where('id_donacion', $id)->lockForUpdate()->first();
            if (!$donacion || $donacion->estado !== 'pendiente') {
                throw new LogicException('Solo se pueden editar donaciones pendientes.');
            }

            if (! empty($datos['id_campana'])) {
                $campana = DB::table('campanas')
                    ->where('id_campana', $datos['id_campana'])
                    ->lockForUpdate()
                    ->first();
                if (!$campana) {
                    throw new LogicException('La campaña seleccionada no existe.');
                }
            }

            if (DB::table('entregas')->where('id_donacion', $id)->exists()) {
                throw new LogicException('Esta donación ya tiene entregas y no se puede cambiar.');
            }

            $camposActualizacion = [
                'id_campana' => $datos['id_campana'] ?? null,
                'fecha_recepcion' => $datos['fecha_recepcion'],
                'evidencia_url' => $datos['evidencia_url'] ?? null,
            ];
            if (Schema::hasColumn('donaciones', 'id_punto')) {
                $camposActualizacion['id_punto'] = $datos['id_punto'] ?? ($donacion->id_punto ?? null);
            }
            DB::table('donaciones')->where('id_donacion', $id)->update($camposActualizacion);

            $especie = DB::table('donaciones_especie')
                ->where('id_donacion', $id)
                ->lockForUpdate()
                ->first();
            if (!$especie) {
                throw new LogicException('La donación no tiene un detalle en especie válido.');
            }

            $producto = $datos['productos'][0] ?? [
                'producto' => $datos['producto'],
                'unidad_medida' => $datos['unidad_medida'],
                'cantidad' => $datos['cantidad'],
                'descripcion' => $datos['descripcion'] ?? null,
            ];
            $bien = $this->resolverTipoBien($producto['producto'], $producto['unidad_medida']);
            DB::table('donaciones_especie')->where('id_donacion', $id)->update([
                'id_tipo_bien' => $bien->id_tipo_bien,
                'descripcion' => $producto['descripcion'] ?? null,
                'cantidad' => $producto['cantidad'],
                'unidad_medida' => $bien->unidad_medida,
            ]);
        }, 3);
    }

    public function eliminar(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $donacion = DB::table('donaciones')->where('id_donacion', $id)->lockForUpdate()->first();
            if (!$donacion || $donacion->estado !== 'pendiente') {
                throw new LogicException('Solo se pueden eliminar donaciones pendientes.');
            }

            DB::table('donaciones_especie')->where('id_donacion', $id)->delete();
            DB::table('donaciones')->where('id_donacion', $id)->delete();
        }, 3);
    }

    public function cambiarEstado(int $id, string $nuevoEstado, int $idUsuario, ?string $motivoRechazo = null): void
    {
        DB::transaction(function () use ($id, $nuevoEstado, $idUsuario, $motivoRechazo): void {
            $donacion = DB::table('donaciones')->where('id_donacion', $id)->lockForUpdate()->first();
            $transiciones = [
                'pendiente' => ['recibida'],
                'recibida' => ['verificada', 'rechazada'],
                'verificada' => [],
                'rechazada' => [],
            ];
            if (!$donacion || !in_array($nuevoEstado, $transiciones[$donacion->estado] ?? [], true)) {
                throw new LogicException('La transición de estado no está permitida.');
            }
            if ($nuevoEstado === 'rechazada' && trim((string) $motivoRechazo) === '') {
                throw new LogicException('Escribe el motivo del rechazo.');
            }

            if ($nuevoEstado === 'verificada') {
                $especie = DB::table('donaciones_especie')
                    ->where('id_donacion', $id)
                    ->lockForUpdate()
                    ->first();
                if ($especie) {
                    $inventario = app(InventarioServiceInterface::class);
                    if (!$inventario->registrarEntrada(
                        (int) $especie->id_tipo_bien,
                        (float) $especie->cantidad,
                        $idUsuario,
                        'donacion',
                        $id
                    )) {
                        throw new RuntimeException('No se pudo registrar la entrada de inventario.');
                    }
                }
            }

            $camposEstado = ['estado' => $nuevoEstado];
            if (Schema::hasColumn('donaciones', 'motivo_rechazo')) {
                $camposEstado['motivo_rechazo'] = $nuevoEstado === 'rechazada' ? trim((string) $motivoRechazo) : null;
            }
            DB::table('donaciones')->where('id_donacion', $id)->update($camposEstado);
        }, 3);
    }

    public function notificarNueva(int $idDonacion): void
    {
        try {
            $detalle = DB::table('donaciones as d')
                ->join('campanas as c', 'c.id_campana', '=', 'd.id_campana')
                ->join('donadores as dn', 'dn.id_donador', '=', 'd.id_donador')
                ->leftJoin('donadores_fisicos as df', 'df.id_donador', '=', 'dn.id_donador')
                ->leftJoin('donadores_morales as dm', 'dm.id_donador', '=', 'dn.id_donador')
                ->leftJoin('donadores_grupos as dg', 'dg.id_donador', '=', 'dn.id_donador')
                ->where('d.id_donacion', $idDonacion)
                ->selectRaw("COALESCE(dm.razon_social, CONCAT(COALESCE(df.nombre, ''), ' ', COALESCE(df.apellido, '')), dg.nombre_grupo, 'Anónimo') AS donador, c.nombre AS campana")
                ->first();
            if (!$detalle) {
                return;
            }

            app(NotificacionService::class)->donacionNueva(
                $idDonacion,
                (string) $detalle->donador,
                (string) $detalle->campana
            );
        } catch (\Throwable $error) {
            Log::error('No se pudo notificar nueva donación.', ['id_donacion' => $idDonacion, 'error' => $error->getMessage()]);
        }
    }

    public function notificarVerificada(int $idDonacion): void
    {
        try {
            $detalle = DB::table('donaciones as d')
                ->join('campanas as c', 'c.id_campana', '=', 'd.id_campana')
                ->where('d.id_donacion', $idDonacion)
                ->select('d.id_usuario_registrador', 'c.nombre as campana')
                ->first();
            if (!$detalle || !$detalle->id_usuario_registrador) {
                return;
            }
            app(NotificacionService::class)->donacionVerificada(
                (int) $detalle->id_usuario_registrador,
                $idDonacion,
                (string) $detalle->campana
            );
        } catch (\Throwable $error) {
            Log::error('No se pudo notificar donación verificada.', ['id_donacion' => $idDonacion, 'error' => $error->getMessage()]);
        }
    }

    private function resolverTipoBien(string $producto, string $unidadMedida): object
    {
        $nombre = trim(preg_replace('/\s+/', ' ', trim($producto)));
        $bien = DB::table('tipos_bien')
            ->whereRaw('LOWER(nombre) = ?', [mb_strtolower($nombre)])
            ->lockForUpdate()
            ->first();

        if (! $bien) {
            $idTipoBien = DB::table('tipos_bien')->insertGetId([
                'nombre' => $nombre,
                'unidad_medida' => $unidadMedida,
                'activo' => true,
            ], 'id_tipo_bien');

            return (object) [
                'id_tipo_bien' => $idTipoBien,
                'nombre' => $nombre,
                'unidad_medida' => $unidadMedida,
                'activo' => true,
            ];
        }

        if (! $bien->activo) {
            DB::table('tipos_bien')
                ->where('id_tipo_bien', $bien->id_tipo_bien)
                ->update(['activo' => true]);
        }

        return $bien;
    }

}
