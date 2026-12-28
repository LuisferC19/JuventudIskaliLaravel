<?php
declare(strict_types=1);

function cargar_config(): array
{
    $ruta = getenv('ISKALI_RESPALDO_CONFIG') ?: __DIR__ . '/config.php';
    if (! is_file($ruta)) {
        fail("Falta {$ruta}. Copie config.ejemplo.php como config.php.");
    }
    $c = require $ruta;
    date_default_timezone_set($c['zona_horaria'] ?? 'America/Mexico_City');
    $env = leer_env(rtrim($c['proyecto'], '/\\') . '/.env');
    $c['env'] = $env;
    $base = ['host' => $env['DB_HOST'] ?? '127.0.0.1', 'puerto' => $env['DB_PORT'] ?? '3306',
        'nombre' => $env['DB_DATABASE'] ?? 'iskali', 'usuario' => $env['DB_USERNAME'] ?? 'root', 'clave' => $env['DB_PASSWORD'] ?? ''];
    $c['bd'] = array_merge($base, $c['bd'] ?? []);
    $c['bd_restaurar'] = array_merge($base, $c['bd_restaurar'] ?? []);
    if (strlen($c['clave']) < 12) {
        fail('La clave de cifrado debe tener al menos 12 caracteres.');
    }
    if (! class_exists(ZipArchive::class) || ! defined('ZipArchive::EM_AES_256')) {
        fail('Active la extension zip de PHP (con cifrado AES-256).');
    }
    return $c;
}

function leer_env(string $ruta): array
{
    $v = [];
    foreach (is_file($ruta) ? file($ruta, FILE_IGNORE_NEW_LINES) : [] as $linea) {
        if (preg_match('/^\s*([A-Z0-9_]+)\s*=\s*(.*?)\s*$/', $linea, $m)) {
            $x = $m[2];
            if (strlen($x) > 1 && ($x[0] === '"' || $x[0] === "'") && $x[-1] === $x[0]) {
                $x = substr($x, 1, -1);
            }
            $v[$m[1]] = $x === 'null' ? '' : $x;
        }
    }
    return $v;
}

function fail(string $m): never
{
    fwrite(STDERR, "ERROR: {$m}\n");
    exit(1);
}

function registro(string $m): void
{
    $linea = '[' . date('Y-m-d H:i:s') . "] {$m}\n";
    echo $linea;
    file_put_contents(__DIR__ . '/respaldo.log', $linea, FILE_APPEND);
}

function binario(array $c, string $nombre): string
{
    $ext = PHP_OS_FAMILY === 'Windows' ? '.exe' : '';
    if ($c['mysql_bin']) {
        return rtrim($c['mysql_bin'], '/\\') . "/{$nombre}{$ext}";
    }
    if (PHP_OS_FAMILY === 'Windows') {
        $hallados = glob("C:/laragon/bin/mysql/*/bin/{$nombre}.exe") ?: [];
        natsort($hallados);
        if ($hallados) {
            return end($hallados);
        }
    }
    return $nombre . $ext;
}

/** Ejecuta mysql/mysqldump sin poner la contraseña en la linea de comandos. */
function ejecutar_mysql(array $c, array $bd, string $programa, array $args, ?string $entrada, ?callable $porLinea = null): void
{
    $opciones = tempnam(sys_get_temp_dir(), 'isk');
    $errores = tempnam(sys_get_temp_dir(), 'ise');
    $esc = fn (string $s) => '"' . addcslashes($s, "\\\"") . '"';
    file_put_contents($opciones, "[client]\nhost={$bd['host']}\nport={$bd['puerto']}\nuser={$esc($bd['usuario'])}\npassword={$esc($bd['clave'])}\n");
    try {
        $p = proc_open(array_merge([binario($c, $programa), "--defaults-extra-file={$opciones}"], $args),
            [0 => $entrada ? ['file', $entrada, 'r'] : ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['file', $errores, 'w']], $t);
        if (! is_resource($p)) {
            throw new RuntimeException("No se pudo ejecutar {$programa}.");
        }
        if (! $entrada) {
            fclose($t[0]);
        }
        while (($linea = fgets($t[1])) !== false) {
            $porLinea && $porLinea($linea);
        }
        fclose($t[1]);
        $codigo = proc_close($p);
        if ($codigo !== 0) {
            throw new RuntimeException("{$programa} fallo ({$codigo}): " . trim((string) file_get_contents($errores)));
        }
    } finally {
        @unlink($opciones);
        @unlink($errores);
    }
}

function conectar(array $bd, ?string $nombre = null): PDO
{
    return new PDO("mysql:host={$bd['host']};port={$bd['puerto']};charset=utf8mb4" . ($nombre ? ";dbname={$nombre}" : ''),
        $bd['usuario'], $bd['clave'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
}

function avisar(array $c, string $asunto, string $texto): void
{
    $e = $c['env'];
    if (($e['MAIL_MAILER'] ?? 'log') !== 'smtp' || ! $c['correo_avisos'] || ! function_exists('curl_init')) {
        registro("AVISO SIN CORREO (configure MAIL_MAILER=smtp en .env): {$asunto}");
        return;
    }
    $de = $e['MAIL_FROM_ADDRESS'] ?? $e['MAIL_USERNAME'];
    $puerto = (int) ($e['MAIL_PORT'] ?? 587);
    $msg = "From: Respaldos Iskali <{$de}>\r\nTo: " . implode(', ', $c['correo_avisos']) . "\r\nSubject: =?UTF-8?B?" . base64_encode($asunto)
        . "?=\r\nDate: " . date('r') . "\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n" . str_replace("\n", "\r\n", $texto) . "\r\n";
    $f = fopen('php://temp', 'w+');
    fwrite($f, $msg);
    rewind($f);
    $h = curl_init(($puerto === 465 ? 'smtps' : 'smtp') . "://{$e['MAIL_HOST']}:{$puerto}");
    curl_setopt_array($h, [CURLOPT_USERNAME => $e['MAIL_USERNAME'] ?? '', CURLOPT_PASSWORD => $e['MAIL_PASSWORD'] ?? '',
        CURLOPT_MAIL_FROM => "<{$de}>", CURLOPT_MAIL_RCPT => array_map(fn ($x) => "<{$x}>", $c['correo_avisos']),
        CURLOPT_USE_SSL => in_array($e['MAIL_HOST'], ['127.0.0.1', 'localhost'], true) ? CURLUSESSL_TRY : CURLUSESSL_ALL,
        CURLOPT_UPLOAD => true, CURLOPT_INFILE => $f, CURLOPT_TIMEOUT => 30]);
    if (curl_exec($h) === false) {
        registro('No se pudo enviar el correo: ' . curl_error($h));
    }
    curl_close($h);
    fclose($f);
}

/** Restaura el .zip en una base de prueba, compara filas, vistas y disparadores, y la borra. */
function probar_restauracion(array $c, string $zipRuta): string
{
    $prueba = $c['bd']['nombre'] . '_prueba_restauracion';
    [$zip, $m] = abrir_respaldo($c, $zipRuta);
    $sql = extraer_sql($zip, $m);
    $pdo = conectar($c['bd_restaurar']);
    try {
        $pdo->exec("DROP DATABASE IF EXISTS `{$prueba}`");
        $pdo->exec("CREATE DATABASE `{$prueba}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        ejecutar_mysql($c, $c['bd_restaurar'], 'mysql', ['--default-character-set=utf8mb4', $prueba], $sql);
        foreach ($m['filas'] as $tabla => $n) {
            $hay = (int) $pdo->query("SELECT COUNT(*) FROM `{$prueba}`.`{$tabla}`")->fetchColumn();
            if ($hay !== $n) {
                throw new RuntimeException("La tabla {$tabla} tiene {$hay} filas y se esperaban {$n}.");
            }
        }
        foreach (['vistas' => "views WHERE table_schema", 'disparadores' => "triggers WHERE trigger_schema"] as $k => $q) {
            $hay = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.{$q} = " . $pdo->quote($prueba))->fetchColumn();
            if ($hay !== $m[$k]) {
                throw new RuntimeException("Se restauraron {$hay} {$k} y se esperaban {$m[$k]}.");
            }
        }
        foreach ($m['archivos'] as $nombre => $sha) {
            $s = $zip->getStream($nombre);
            $h = hash_init('sha256');
            if (! $s) {
                throw new RuntimeException("Falta el archivo {$nombre}.");
            }
            hash_update_stream($h, $s);
            fclose($s);
            if (hash_final($h) !== $sha) {
                throw new RuntimeException("El archivo {$nombre} esta dañado.");
            }
        }
    } finally {
        @unlink($sql);
        $zip->close();
        $pdo->exec("DROP DATABASE IF EXISTS `{$prueba}`");
    }
    return count($m['filas']) . ' tablas, ' . array_sum($m['filas']) . " filas, {$m['vistas']} vistas, {$m['disparadores']} disparadores, " . count($m['archivos']) . ' archivos';
}

function abrir_respaldo(array $c, string $ruta): array
{
    $zip = new ZipArchive;
    if ($zip->open($ruta) !== true) {
        throw new RuntimeException("No se pudo abrir {$ruta}.");
    }
    $zip->setPassword($c['clave']);
    $json = $zip->getFromName('manifiesto.json');
    if ($json === false) {
        throw new RuntimeException('Clave incorrecta o respaldo dañado.');
    }
    return [$zip, json_decode($json, true, 512, JSON_THROW_ON_ERROR)];
}

function extraer_sql(ZipArchive $zip, array $m): string
{
    $sql = tempnam(sys_get_temp_dir(), 'iss');
    $s = $zip->getStream('base.sql');
    if (! $s || file_put_contents($sql, $s) === false || hash_file('sha256', $sql) !== $m['sha256_sql']) {
        @unlink($sql);
        throw new RuntimeException('La base dentro del respaldo esta dañada.');
    }
    fclose($s);
    return $sql;
}
