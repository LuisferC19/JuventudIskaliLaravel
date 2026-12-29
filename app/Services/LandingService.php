<?php

namespace App\Services;

use App\Models\Actividad;
use App\Models\CmsAliado;
use App\Models\CmsAjuste;
use App\Models\CmsBanner;
use App\Models\CmsEje;
use App\Models\CmsHito;
use App\Models\CmsPublicacion;
use App\Models\PuntoAcopio;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LandingService
{
    public function __construct(private readonly CmsService $cms) {}

    public function datos(): array
    {
        $hoy = now()->toDateString();
        $clave = "landing:v{$this->cms->version()}:{$hoy}";

        return Cache::remember($clave, 600, function () use ($hoy): array {
            $ajustes = $this->ajustes();
            $whatsapp = whatsapp_landing_url($ajustes['contacto_whatsapp'] ?? null, $ajustes['whatsapp_mensaje'] ?? null);

            return [
                'aviso' => $this->aviso($hoy),
                'ejes' => $this->ejes(),
                'hitos' => $this->hitos(),
                'publicaciones' => $this->publicaciones(),
                'actividades' => $this->actividades(),
                'puntos' => $this->puntos(),
                'aliados' => $this->aliados(),
                'ajustes' => $ajustes,
                'cifras' => $this->cifras($ajustes),
                'whatsapp' => $whatsapp,
            ];
        });
    }

    private function ajustes(): array
    {
        $claves = CmsService::CLAVES_PERMITIDAS;
        $valores = Schema::hasTable('cms_ajustes')
            ? CmsAjuste::query()->whereIn('clave', $claves)->pluck('valor', 'clave')->all()
            : [];

        $valores['sitio_titulo'] = trim((string) ($valores['sitio_titulo'] ?? '')) ?: 'Colectivo Juventud Iskali';
        $valores['sitio_descripcion'] = trim((string) ($valores['sitio_descripcion'] ?? '')) ?: 'Colectivo juvenil de servicio y cuidado del ambiente en San Martín Texmelucan y Tlaxcala.';
        $valores['hero_texto'] = trim((string) ($valores['hero_texto'] ?? '')) ?: 'Colectivo juvenil de servicio y cuidado del ambiente en San Martín Texmelucan y Tlaxcala.';
        $valores['nosotros_texto'] = trim((string) ($valores['nosotros_texto'] ?? '')) ?: 'Desarrollamos actividades de servicio a favor de la sociedad y de protección ambiental, en San Martín Texmelucan y Tlaxcala.';
        $valores['hero_titulo'] = trim((string) ($valores['hero_titulo'] ?? '')) ?: "Nadie puede hacerlo todo,\npero todos podemos\nhacer algo.";
        $valores['titulo_nosotros'] = trim((string) ($valores['titulo_nosotros'] ?? '')) ?: 'Jóvenes que se organizan para que nadie se quede atrás.';
        $valores['titulo_hacemos'] = trim((string) ($valores['titulo_hacemos'] ?? '')) ?: 'Lo que hacemos.';
        $valores['titulo_historia'] = trim((string) ($valores['titulo_historia'] ?? '')) ?: 'Nuestra historia, año con año.';
        $valores['titulo_noticias'] = trim((string) ($valores['titulo_noticias'] ?? '')) ?: 'Noticias y actividades';
        $valores['titulo_ayudar'] = trim((string) ($valores['titulo_ayudar'] ?? '')) ?: 'Hay un lugar para ti.';
        $valores['titulo_acopios'] = trim((string) ($valores['titulo_acopios'] ?? '')) ?: 'Acopios: qué recibimos y dónde.';
        $valores['titulo_aliados'] = trim((string) ($valores['titulo_aliados'] ?? '')) ?: 'Gracias a quienes caminan con nosotros.';
        $valores['titulo_redes'] = trim((string) ($valores['titulo_redes'] ?? '')) ?: 'Síguenos y entérate primero.';
        foreach (['contacto_whatsapp','whatsapp_mensaje','contacto_direccion','contacto_correo','contacto_horario','red_facebook','red_instagram','red_tiktok','aviso_privacidad'] as $clave) {
            $valores[$clave] = trim((string) ($valores[$clave] ?? ''));
        }
        $valores['efectos_activo'] = in_array((string) ($valores['efectos_activo'] ?? '1'), ['0','1'], true)
            ? (string) ($valores['efectos_activo'] ?? '1')
            : '1';
        $valores['efectos_estacion'] = in_array(($valores['efectos_estacion'] ?? 'auto'), ['auto','invierno','primavera','verano','otono'], true)
            ? ($valores['efectos_estacion'] ?? 'auto')
            : 'auto';
        return $valores;
    }

    private function aviso(string $hoy): ?array
    {
        if (! Schema::hasTable('cms_banners')) return null;
        $aviso = CmsBanner::query()
            ->where('activo', true)
            ->where(fn ($q) => $q->whereNull('visible_desde')->orWhere('visible_desde', '<=', $hoy))
            ->where(fn ($q) => $q->whereNull('visible_hasta')->orWhere('visible_hasta', '>=', $hoy))
            ->orderBy('orden')->orderBy('id_banner')->first();
        if (! $aviso) return null;
        $url = url_segura($aviso->boton_url);
        return [
            'id' => (int) $aviso->id_banner,
            'titulo' => $aviso->titulo,
            'texto' => $aviso->texto,
            'imagen' => $this->cms->imagenUrl($aviso->imagen),
            'alt' => $aviso->alt ?: '',
            'boton_texto' => $aviso->boton_texto,
            'boton_url' => $url,
            'updated_at' => optional($aviso->updated_at)->timestamp,
        ];
    }

    private function ejes(): array
    {
        if (! Schema::hasTable('cms_ejes')) return [];
        return CmsEje::activos()->get()->map(function (CmsEje $eje): array {
            $proyectos = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $eje->proyectos))));
            return [
                'clave' => $eje->clave,
                'nombre' => $eje->nombre,
                'descripcion' => $eje->descripcion,
                'proyectos' => $proyectos,
                'imagen' => $this->imagenPublica($eje->imagen),
                'alt' => $eje->alt ?: '',
            ];
        })->all();
    }

    private function hitos(): array
    {
        if (! Schema::hasTable('cms_hitos')) return [];
        return CmsHito::activos()->orderBy('anio')->get()->map(fn (CmsHito $h) => [
            'anio' => (int) $h->anio,
            'titulo' => $h->titulo,
            'texto' => $h->texto && ! str_starts_with($h->texto, 'Texto por completar desde el panel') ? $h->texto : '',
            'imagen' => $this->imagenPublica($h->imagen),
            'alt' => $h->alt ?: '',
        ])->reject(fn (array $h) => $h['texto'] === '' && ! $h['imagen'] && $h['titulo'] === "Actividades de {$h['anio']}")->values()->all();
    }

    private function publicaciones(): array
    {
        if (! Schema::hasTable('cms_publicaciones')) return [];
        return CmsPublicacion::query()
            ->where('activo', true)->where('sin_menores_confirmado', true)
            ->orderByDesc('destacado')->orderByDesc('fecha_jornada')->limit(12)->get()
            ->map(fn (CmsPublicacion $p) => [
                'titulo' => $p->titulo,
                'descripcion' => $p->descripcion ?: '',
                'imagen' => $this->imagenPublica($p->imagen),
                'alt' => $p->alt ?: '',
                'fecha' => $p->fecha_jornada ? $p->fecha_jornada->locale('es')->translatedFormat('j \\d\\e F') : '',
            ])->all();
    }

    private function actividades(): array
    {
        if (! Schema::hasTable('actividades') || ! Schema::hasColumn('actividades', 'publicar_en_web')) return [];
        $etiquetas = [
            'san_martin' => 'San Martín Texmelucan',
            'tlaxcala' => 'Tlaxcala',
            'ambas' => 'San Martín Texmelucan y Tlaxcala',
            'otra' => 'Otra sede',
        ];
        return Actividad::query()
            ->select(['id_actividad','titulo','fecha_inicio','zona'])
            ->where('publicar_en_web', true)
            ->whereIn('estado', ['planeada','programada','en_proceso','en_curso'])
            ->where('fecha_inicio', '>=', now()->startOfDay())
            ->orderBy('fecha_inicio')->limit(40)->get()
            ->map(fn (Actividad $a) => [
                'id' => (int) $a->id_actividad,
                'titulo' => $a->titulo,
                'fecha_iso' => $a->fecha_inicio->toIso8601String(),
                'zona' => $etiquetas[$a->zona] ?? 'Otra sede',
            ])->all();
    }

    private function puntos(): array
    {
        if (! Schema::hasTable('puntos_acopio')) return ['smt'=>[],'tlx'=>[]];
        $resultado = ['smt'=>[],'tlx'=>[]];
        PuntoAcopio::query()->where('activo', true)->orderBy('orden')->get()->each(function (PuntoAcopio $p) use (&$resultado): void {
            if (collect([$p->nombre, $p->direccion, $p->referencia, $p->horario, $p->insumos_prioritarios])
                ->contains(fn ($dato) => $dato && preg_match('/\b(?:pendiente|por completar|por confirmar|ejemplo)\b/i', $dato))) {
                return;
            }

            $clave = $p->sede === 'tlaxcala' ? 'tlx' : 'smt';
            $resultado[$clave][] = [
                'nombre' => $p->nombre,
                'direccion' => $p->direccion,
                'referencia' => $p->referencia,
                'telefono' => $p->telefono,
                'horario' => $p->horario,
                'insumos' => $p->insumos_prioritarios,
                'maps_url' => url_segura($p->maps_url),
                'maps_query' => $p->direccion && ! preg_match('/por completar|por confirmar|direcci[oó]n pendiente|direccion pendiente|ejemplo/i', $p->direccion)
                    ? urlencode($p->nombre.', '.$p->direccion.($p->sede === 'tlaxcala' ? ', Tlaxcala' : ', San Martín Texmelucan, Puebla'))
                    : null,
            ];
        });
        return $resultado;
    }

    private function aliados(): array
    {
        if (! Schema::hasTable('cms_aliados')) return [];
        return CmsAliado::query()->where('activo', true)->orderBy('orden')->get()->map(fn (CmsAliado $a) => [
            'nombre' => $a->nombre,
            'logo' => $this->cms->imagenUrl($a->logo),
            'url' => url_segura($a->url),
        ])->all();
    }

    private function imagenPublica(?string $ruta): ?string
    {
        if (! $ruta || $ruta === 'img/landing/imagen-prueba.jpg') return null;
        return $this->cms->imagenUrl($ruta);
    }

    private function cifras(array $ajustes): array
    {
        if (($ajustes['mostrar_cifras'] ?? '1') !== '1') return [];
        $tablas = fn (string $tabla): bool => Schema::hasTable($tabla);
        $voluntarios = $tablas('usuarios') && $tablas('roles')
            ? (int) DB::table('usuarios as u')->join('roles as r','r.id_rol','=','u.id_rol')->where('r.slug','voluntario')->where('u.estatus','ACTIVO')->count()
            : 0;
        $familias = $tablas('entregas') && $tablas('beneficiarios')
            ? (int) DB::table('entregas')->where('estado','completada')->distinct()->count('id_beneficiario')
            : 0;
        $articulos = $tablas('donaciones_especie') && $tablas('donaciones')
            ? (int) DB::table('donaciones_especie as de')->join('donaciones as d','d.id_donacion','=','de.id_donacion')->where('d.estado','verificada')->sum('de.cantidad')
            : 0;
        $campanas = $tablas('campanas') ? (int) DB::table('campanas')->where('estado','activa')->count() : 0;
        $resultado = compact('voluntarios','familias','articulos','campanas');
        return array_sum($resultado) === 0 ? [] : $resultado;
    }
}
