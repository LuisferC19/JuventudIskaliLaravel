<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

class DiplomaService
{
    public function siguienteFolio(string $prefijo = 'DON'): string
    {
        return DB::transaction(function () use ($prefijo): string {
            $anio = now()->year;
            $inicio = "ISK-{$prefijo}-{$anio}-";
            $folios = DB::table('reconocimientos')
                ->where('folio', 'like', $inicio.'%')
                ->lockForUpdate()
                ->pluck('folio');

            $maximo = 0;
            foreach ($folios as $folio) {
                if (preg_match('/^ISK-'.preg_quote($prefijo, '/').'-'.$anio.'-(\d{5})$/', (string) $folio, $coincidencia)) {
                    $maximo = max($maximo, (int) $coincidencia[1]);
                }
            }

            return $inicio.str_pad((string) ($maximo + 1), 5, '0', STR_PAD_LEFT);
        });
    }

    public function emitirDonador(
        int $idDonador,
        ?int $idCampana,
        string $descripcion,
        ?string $otorgadoPor,
        int $idUsuarioEmisor
    ): int {
        return DB::transaction(function () use ($idDonador, $idCampana, $descripcion, $otorgadoPor, $idUsuarioEmisor): int {
            $donador = DB::table('donadores as d')
                ->leftJoin('niveles_gamificacion as n', 'n.id_nivel', '=', 'd.id_nivel')
                ->where('d.id_donador', $idDonador)
                ->select('n.nombre as nivel')
                ->first();
            abort_if(! $donador, 404);

            $aportaciones = DB::table('donaciones')
                ->where('id_donador', $idDonador)
                ->where('estado', 'verificada')
                ->count();
            $beneficiarios = DB::table('entregas as e')
                ->join('donaciones as d', 'd.id_donacion', '=', 'e.id_donacion')
                ->where('d.id_donador', $idDonador)
                ->where('e.estado', 'completada')
                ->distinct()
                ->count('e.id_beneficiario');

            return (int) DB::table('reconocimientos')->insertGetId([
                'id_donador' => $idDonador,
                'id_campana' => $idCampana,
                'tipo' => 'diploma',
                'nivel' => $donador->nivel ?: 'Bronce',
                'total_aportaciones' => $aportaciones,
                'total_beneficiarios' => $beneficiarios,
                'periodo' => (string) now()->year,
                'descripcion' => $descripcion,
                'folio' => $this->siguienteFolio('DON'),
                'fecha_emision' => now(),
                'id_usuario_emisor' => $idUsuarioEmisor,
                'otorgado_por' => $otorgadoPor ?: config('iskali.institucion.firmas.0.nombre'),
            ], 'id_reconocimiento');
        });
    }

    public function emitirVoluntario(
        int $idVoluntario,
        string $descripcion,
        ?string $otorgadoPor,
        int $idUsuarioEmisor
    ): int {
        return DB::transaction(function () use ($idVoluntario, $descripcion, $otorgadoPor, $idUsuarioEmisor): int {
            $voluntario = DB::table('voluntarios')
                ->where('id_voluntario', $idVoluntario)
                ->first(['id_usuario']);
            abort_if(! $voluntario, 404);

            $asistencias = DB::table('asistencia_voluntarios')
                ->where('id_voluntario', $idVoluntario)
                ->where('presente', true)
                ->count();

            return (int) DB::table('reconocimientos')->insertGetId([
                'id_usuario' => $voluntario->id_usuario,
                'tipo' => 'voluntario',
                'nivel' => null,
                'total_aportaciones' => $asistencias,
                'total_beneficiarios' => 0,
                'periodo' => (string) now()->year,
                'descripcion' => $descripcion,
                'folio' => $this->siguienteFolio('VOL'),
                'fecha_emision' => now(),
                'id_usuario_emisor' => $idUsuarioEmisor,
                'otorgado_por' => $otorgadoPor ?: config('iskali.institucion.firmas.0.nombre'),
            ], 'id_reconocimiento');
        });
    }

    public function emitir(int $idDonador, ?int $idCampana, string $descripcion, ?string $otorgadoPor, int $idUsuarioEmisor): int
    {
        return $this->emitirDonador($idDonador, $idCampana, $descripcion, $otorgadoPor, $idUsuarioEmisor);
    }

    public function pdf(int $idReconocimiento): string
    {
        $reconocimiento = DB::table('reconocimientos')
            ->where('id_reconocimiento', $idReconocimiento)
            ->first();
        abort_if(! $reconocimiento, 404);

        if ($reconocimiento->id_donador !== null) {
            $donador = DB::table('donadores as d')
                ->leftJoin('donadores_fisicos as df', 'df.id_donador', '=', 'd.id_donador')
                ->leftJoin('donadores_morales as dm', 'dm.id_donador', '=', 'd.id_donador')
                ->leftJoin('donadores_grupos as dg', 'dg.id_donador', '=', 'd.id_donador')
                ->where('d.id_donador', $reconocimiento->id_donador)
                ->select('d.tipo_donante', 'df.nombre', 'df.apellido', 'dm.razon_social', 'dg.nombre_grupo')
                ->first();

            $receptor = match ($donador->tipo_donante ?? null) {
                'persona' => trim(($donador->nombre ?? '').' '.($donador->apellido ?? '')) ?: 'Donador',
                'organizacion' => $donador->razon_social ?: 'Organización donante',
                'grupo' => $donador->nombre_grupo ?: 'Grupo donante',
                default => 'Donador anónimo',
            };
            $etiqueta = match ($donador->tipo_donante ?? null) {
                'persona' => 'Persona física',
                'organizacion' => 'Persona moral',
                'grupo' => 'Grupo',
                default => 'Donador anónimo',
            };
            $nivel = collect(config('iskali.niveles'))
                ->first(fn (array $definicion): bool => mb_strtolower($definicion['nombre']) === mb_strtolower((string) $reconocimiento->nivel))
                ?? config('iskali.niveles.bronce');

            return Pdf::loadView('pdf.diploma_donador', [
                'reconocimiento' => $reconocimiento,
                'receptor' => $receptor,
                'etiqueta' => $etiqueta,
                'nivel' => $nivel,
                'urlVerificacion' => route('verificar.diploma', $reconocimiento->folio),
            ])->setPaper([0, 0, 841.89, 595.28])->output();
        }

        $voluntario = DB::table('voluntarios as v')
            ->join('usuarios as u', 'u.id_usuario', '=', 'v.id_usuario')
            ->leftJoin('bolsa_voluntario as b', 'b.id_voluntario', '=', 'v.id_voluntario')
            ->where('v.id_usuario', $reconocimiento->id_usuario)
            ->select('u.nombre', 'u.apellido', 'b.puntos_campamento')
            ->first();

        return Pdf::loadView('pdf.diploma_voluntario', [
            'reconocimiento' => $reconocimiento,
            'receptor' => trim(($voluntario->nombre ?? '').' '.($voluntario->apellido ?? '')) ?: 'Voluntario',
            'puntos' => (int) ($voluntario->puntos_campamento ?? 0),
        ])->setPaper([0, 0, 841.89, 595.28])->output();
    }
}
