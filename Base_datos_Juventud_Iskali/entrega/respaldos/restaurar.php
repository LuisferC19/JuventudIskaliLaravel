<?php
// Uso:  php restaurar.php copias/archivo.zip --probar
//       php restaurar.php copias/archivo.zip --base=iskali_restaurada [--archivos=carpeta]
// Nunca escribe sobre una base que ya tenga tablas.
declare(strict_types=1);
require __DIR__ . '/comun.php';

$c = cargar_config();
$ruta = $argv[1] ?? '';
$op = getopt_simple(array_slice($argv, 2));
if (! is_file($ruta) || (! isset($op['probar']) && empty($op['base']))) {
    fail('Uso: php restaurar.php archivo.zip --probar | --base=NOMBRE [--archivos=carpeta]');
}

try {
    if (isset($op['probar'])) {
        registro('Restauracion de prueba correcta: ' . probar_restauracion($c, $ruta));
        exit(0);
    }
    $base = $op['base'];
    if (! preg_match('/^[A-Za-z0-9_]{1,60}$/', $base)) {
        fail('Nombre de base no valido.');
    }
    $pdo = conectar($c['bd_restaurar']);
    $q = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ?');
    $q->execute([$base]);
    if ((int) $q->fetchColumn() > 0) {
        fail("La base {$base} ya tiene tablas. Use un nombre nuevo.");
    }
    [$zip, $m] = abrir_respaldo($c, $ruta);
    $sql = extraer_sql($zip, $m);
    try {
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$base}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        ejecutar_mysql($c, $c['bd_restaurar'], 'mysql', ['--default-character-set=utf8mb4', $base], $sql);
    } finally {
        @unlink($sql);
    }
    if (! empty($op['archivos'])) {
        foreach (array_keys($m['archivos']) as $nombre) {
            if (str_contains($nombre, '..') || ! $zip->extractTo($op['archivos'], $nombre)) {
                throw new RuntimeException("No se pudo extraer {$nombre}.");
            }
        }
    }
    registro("Base restaurada en {$base}. Revisela y despues cambie DB_DATABASE en .env.");
} catch (Throwable $e) {
    fail($e->getMessage());
}

function getopt_simple(array $args): array
{
    $r = [];
    foreach ($args as $a) {
        if (preg_match('/^--([a-z]+)(?:=(.*))?$/', $a, $m)) {
            $r[$m[1]] = $m[2] ?? true;
        }
    }
    return $r;
}
