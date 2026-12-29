<?php

namespace App\Services;

use App\Models\CmsAjuste;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class CmsService
{
    public const CLAVES_PERMITIDAS = [
        'sitio_titulo','sitio_descripcion','hero_texto','nosotros_texto','mostrar_cifras',
        'contacto_whatsapp','whatsapp_mensaje','contacto_direccion','contacto_correo','contacto_horario',
        'red_facebook','red_instagram','red_tiktok','aviso_privacidad',
        'hero_titulo','titulo_nosotros','titulo_hacemos','titulo_historia','titulo_noticias',
        'titulo_ayudar','titulo_acopios','titulo_aliados','titulo_redes','efectos_activo','efectos_estacion',
    ];

    public function ajuste(string $clave, ?string $default = null): ?string
    {
        return CmsAjuste::query()->where('clave', $clave)->value('valor') ?? $default;
    }

    public function ajustes(array $claves): array
    {
        $filtradas = array_values(array_intersect($claves, self::CLAVES_PERMITIDAS));
        $valores = CmsAjuste::query()->whereIn('clave', $filtradas)->pluck('valor', 'clave');
        $resultado = [];
        foreach ($filtradas as $clave) {
            $resultado[$clave] = $valores[$clave] ?? null;
        }
        return $resultado;
    }

    public function guardarAjustes(array $datos): void
    {
        foreach ($datos as $clave => $valor) {
            if (! in_array($clave, self::CLAVES_PERMITIDAS, true)) {
                throw new RuntimeException('Clave de ajuste no permitida.');
            }
            CmsAjuste::query()->updateOrCreate(
                ['clave' => $clave],
                ['valor' => is_string($valor) ? strip_tags($valor) : null, 'grupo' => $this->grupoAjuste($clave)]
            );
        }
    }

    public function imagenUrl(?string $ruta): ?string
    {
        if (! $ruta) return null;
        return str_starts_with($ruta, 'img/') ? asset($ruta) : '/storage/'.ltrim($ruta, '/');
    }

    public function guardarImagen(UploadedFile $archivo, string $carpeta, int $maxAncho, int $calidad = 85): string
    {
        $tamano = @getimagesize($archivo->getRealPath());
        if (! is_array($tamano) || ! isset($tamano[2])) {
            throw new RuntimeException('El archivo no contiene una imagen válida.');
        }
        if (($tamano[0] * $tamano[1]) > 20_000_000) {
            throw new RuntimeException('La imagen supera los 20 megapíxeles. Usa una fotografía de menor resolución.');
        }
        $tipos = [IMAGETYPE_JPEG => ['jpeg','jpg'], IMAGETYPE_PNG => ['png','png'], IMAGETYPE_WEBP => ['webp','webp']];
        if (! isset($tipos[$tamano[2]]) || ! extension_loaded('gd')) {
            throw new RuntimeException('Solo se permiten imágenes JPEG, PNG o WebP reales.');
        }
        $tipo = $tamano[2];
        $origen = match ($tipo) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($archivo->getRealPath()),
            IMAGETYPE_PNG => imagecreatefrompng($archivo->getRealPath()),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? imagecreatefromwebp($archivo->getRealPath()) : false,
        };
        if (! $origen) throw new RuntimeException('No fue posible procesar la imagen.');

        $anchura = imagesx($origen);
        $altura = imagesy($origen);
        if ($tipo === IMAGETYPE_JPEG) {
            $exif = function_exists('exif_read_data') ? @exif_read_data($archivo->getRealPath()) : false;
            $origen = $this->rotarExif($origen, is_array($exif) ? ($exif['Orientation'] ?? null) : null);
            $anchura = imagesx($origen); $altura = imagesy($origen);
        }
        $nuevoAncho = min($anchura, $maxAncho);
        $nuevoAlto = (int) round($altura * ($nuevoAncho / $anchura));
        $destino = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
        if ($tipo === IMAGETYPE_PNG) {
            imagealphablending($destino, false);
            imagesavealpha($destino, true);
            $transparent = imagecolorallocatealpha($destino, 0, 0, 0, 127);
            imagefilledrectangle($destino, 0, 0, $nuevoAncho, $nuevoAlto, $transparent);
        }
        imagecopyresampled($destino, $origen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $anchura, $altura);
        ob_start();
        if ($tipo === IMAGETYPE_JPEG) imagejpeg($destino, null, $calidad);
        elseif ($tipo === IMAGETYPE_PNG) imagepng($destino, null, 9);
        else imagewebp($destino, null, $calidad);
        $contenido = ob_get_clean();
        imagedestroy($origen); imagedestroy($destino);
        $ext = $tipo === IMAGETYPE_JPEG ? 'jpg' : ($tipo === IMAGETYPE_PNG ? 'png' : 'webp');
        $ruta = 'cms/'.$carpeta.'/'.Str::uuid().'.'.$ext;
        Storage::disk('public')->put($ruta, $contenido);
        return $ruta;
    }

    public function eliminarImagen(?string $ruta): void
    {
        if ($ruta && str_starts_with($ruta, 'cms/')) {
            Storage::disk('public')->delete($ruta);
        }
    }

    public function version(): int
    {
        return (int) (Cache::get('cms:version', 0));
    }

    public function invalidar(): int
    {
        $actual = $this->version();
        $siguiente = $actual + 1;
        Cache::forever('cms:version', $siguiente);
        return $siguiente;
    }

    private function rotarExif($imagen, ?int $orientacion)
    {
        return match ($orientacion) {
            3 => imagerotate($imagen, 180, 0),
            6 => imagerotate($imagen, -90, 0),
            8 => imagerotate($imagen, 90, 0),
            default => $imagen,
        };
    }

    private function grupoAjuste(string $clave): string
    {
        if (str_starts_with($clave, 'efectos_')) return 'decoracion';
        if (str_starts_with($clave, 'eje_') || str_starts_with($clave, 'nosotros_')) return 'nosotros';
        if (str_starts_with($clave, 'contacto_') || str_starts_with($clave, 'red_')) return 'contacto';
        if ($clave === 'aviso_privacidad') return 'legal';
        if (str_starts_with($clave, 'hero_')) return 'portada';
        return 'general';
    }
}
