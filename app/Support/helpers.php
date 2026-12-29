<?php

use App\Services\PermisosUsuario;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Facades\Auth;

if (! function_exists('cms_imagen_url')) {
    function cms_imagen_url(?string $ruta): ?string
    {
        return app(\App\Services\CmsService::class)->imagenUrl($ruta);
    }
}

if (! function_exists('cms_ajuste')) {
    function cms_ajuste(string $clave, ?string $default = null): ?string
    {
        return app(\App\Services\CmsService::class)->ajuste($clave, $default);
    }

    if (! function_exists('titulo_resaltado')) {
        function titulo_resaltado(string $titulo, ?string $frasePredeterminada = null): string
        {
            if ($frasePredeterminada && ! str_contains($titulo, '*')) {
                $titulo = str_replace($frasePredeterminada, "*{$frasePredeterminada}*", $titulo);
            }

            $escapado = e($titulo);
            return preg_replace('/\*([^*]+)\*/', '<span class="u">$1</span>', $escapado) ?? $escapado;
        }
    }

    if (! function_exists('url_segura')) {
        function url_segura(?string $url): ?string
        {
            $url = trim((string) $url);
            if ($url === '') return null;
            if (str_starts_with($url, '/') || str_starts_with($url, '#')) return $url;
            if (filter_var($url, FILTER_VALIDATE_URL) && preg_match('/^https?:\/\//i', $url)) return $url;
            return null;
        }
    }

    if (! function_exists('whatsapp_landing_url')) {
        function whatsapp_landing_url(?string $telefono, ?string $mensaje = null): ?string
        {
            $digitos = preg_replace('/\D/', '', (string) $telefono);
            if ($digitos === null) return null;
            if (strlen($digitos) >= 12 && strlen($digitos) <= 13 && str_starts_with($digitos, '52')) {
                $pais = $digitos;
            } elseif (strlen($digitos) >= 10 && strlen($digitos) <= 13) {
                $pais = '52'.$digitos;
            } else {
                return null;
            }
            $texto = trim((string) $mensaje);
            return 'https://wa.me/'.$pais.($texto !== '' ? '?text='.rawurlencode($texto) : '');
        }
    }
}

if (! function_exists('imagen_base64')) {
    function imagen_base64(string $rutaPublica): string
    {
        $ruta = public_path(ltrim($rutaPublica, '/'));
        if (! is_file($ruta)) {
            return '';
        }

        $tipo = mime_content_type($ruta) ?: 'application/octet-stream';

        return 'data:'.$tipo.';base64,'.base64_encode((string) file_get_contents($ruta));
    }
}

if (! function_exists('recurso_iskali_base64')) {
    function recurso_iskali_base64(string $archivo): string
    {
        if ($archivo === '' || basename($archivo) !== $archivo || str_contains($archivo, '\\')) {
            return '';
        }

        $ruta = resource_path('img/logos-sellos-firmas-iskali/'.$archivo);
        if (! is_file($ruta)) {
            return '';
        }

        $tipo = mime_content_type($ruta) ?: 'application/octet-stream';

        return 'data:'.$tipo.';base64,'.base64_encode((string) file_get_contents($ruta));
    }
}

if (! function_exists('qr_base64')) {
    function qr_base64(string $url): string
    {
        $png = (new Builder(
            writer: new PngWriter,
            data: $url,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 300,
            margin: 0,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
        ))->build()->getString();

        return 'data:image/png;base64,'.base64_encode($png);
    }
}

if (! function_exists('cuadricula_base64')) {
    function cuadricula_base64(): string
    {
        $imagen = imagecreatetruecolor(83, 83);
        $papel = imagecolorallocate($imagen, 255, 253, 248);
        $linea = imagecolorallocate($imagen, 205, 239, 240);
        imagefill($imagen, 0, 0, $papel);
        imagefilledrectangle($imagen, 0, 0, 82, 1, $linea);
        imagefilledrectangle($imagen, 0, 0, 1, 82, $linea);

        ob_start();
        imagepng($imagen);
        $png = ob_get_clean();
        imagedestroy($imagen);

        if ($png === false) {
            throw new RuntimeException('No se pudo generar la cuadrícula para el PDF.');
        }

        return 'data:image/png;base64,'.base64_encode($png);
    }
}

if (! function_exists('usuarioPuede')) {
    function usuarioPuede(string $modulo, ?string $accion = null): bool
    {
        return app(PermisosUsuario::class)->usuarioPuede(Auth::user(), $modulo, $accion);
    }
}

if (! function_exists('navegacion_portal_activa')) {
    function navegacion_portal_activa(string ...$rutas): string
    {
        return request()->routeIs(...$rutas) ? 'activa' : '';
    }
}
