<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TarjetaCumpleanosService
{
    public function generar(int $idVoluntario, string $variante = 'voluntario'): string
    {
        abort_unless(in_array($variante, ['voluntario', 'directivo'], true), 422);

        $voluntario = DB::table('voluntarios as v')
            ->join('usuarios as u', 'u.id_usuario', '=', 'v.id_usuario')
            ->where('v.id_voluntario', $idVoluntario)
            ->first(['v.fecha_nacimiento', 'v.zona_asignada', 'u.nombre', 'u.apellido']);
        abort_if(! $voluntario, 404);

        $nombre = trim(($voluntario->nombre ?? '').' '.($voluntario->apellido ?? ''));
        $fecha = $voluntario->fecha_nacimiento
            ? Carbon::parse($voluntario->fecha_nacimiento)->locale('es')->translatedFormat('j \d\e F')
            : 'Fecha no disponible';
        $sede = match ($voluntario->zona_asignada) {
            'san_martin' => 'SMT',
            'tlaxcala' => 'TLX',
            'ambas' => 'SMT / TLX',
            default => 'Otra sede',
        };
        $mensaje = $variante === 'directivo'
            ? "Hoy es el cumpleaños de nuestro voluntario(a) {$nombre} (sede {$sede}). No olvides felicitarle y agradecer su compromiso con el colectivo."
            : 'Hoy celebramos contigo. Gracias por regalar tu tiempo, tus ganas y tu corazón a cada jornada de servicio. Que este nuevo año de vida venga lleno de salud, alegría y muchas sonrisas compartidas.';

        return Pdf::loadView('pdf.tarjeta_cumpleanos', compact('nombre', 'fecha', 'sede', 'mensaje', 'variante'))
            ->setPaper([0, 0, 595.28, 419.53])
            ->output();
    }
}
