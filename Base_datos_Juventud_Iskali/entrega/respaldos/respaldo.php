<?php
// Uso:  php respaldo.php            (automatico: hace el semanal, mensual y anual que toquen)
//       php respaldo.php manual     (tambien: semanal, mensual, anual)
declare(strict_types=1);
require __DIR__ . '/comun.php';

$c = cargar_config();
$pedido = $argv[1] ?? 'auto';
if (! in_array($pedido, ['auto', 'semanal', 'mensual', 'anual', 'manual'], true)) {
    fail('Tipo no valido: use auto, semanal, mensual, anual o manual.');
}
$destino = rtrim($c['destino'], '/\\');
is_dir($destino) || mkdir($destino, 0700, true);

$candado = fopen($destino . '/.candado', 'c');
if (! flock($candado, LOCK_EX | LOCK_NB)) {
    fail('Ya hay un respaldo en marcha.');
}

$tipos = [$pedido];
if ($pedido === 'auto') {
    // Toca si no existe uno correcto desde que empezo el periodo (asi se recupera si la PC estuvo apagada)
    $inicio = ['semanal' => strtotime(date('w') === '0' ? 'today' : 'last sunday'),
        'mensual' => strtotime('first day of this month 00:00'),
        'anual' => strtotime(date('Y') . '-01-01 00:00')];
    $tipos = array_values(array_filter(array_keys($inicio), function ($t) use ($destino, $inicio) {
        foreach (glob("{$destino}/iskali_{$t}_*.zip") ?: [] as $f) {
            if (fecha_de($f) >= $inicio[$t]) {
                return false;
            }
        }
        return true;
    }));
}

$fallo = false;
foreach ($tipos as $tipo) {
    try {
        respaldar($c, $destino, $tipo);
    } catch (Throwable $e) {
        $fallo = true;
        registro("FALLO respaldo {$tipo}: " . $e->getMessage());
        anotar($c, "iskali_{$tipo}_fallido", $tipo, 'error', 0, null, false, false, mb_substr($e->getMessage(), 0, 250));
        avisar($c, "Iskali: FALLO el respaldo {$tipo}", $e->getMessage());
    }
}
if (! $fallo) {
    purgar($c, $destino);
}
exit($fallo ? 1 : 0);

function fecha_de(string $f): int
{
    preg_match('/_(\d{8})_(\d{6})\.zip$/', $f, $m);
    return $m ? DateTime::createFromFormat('YmdHis', $m[1] . $m[2])->getTimestamp() : 0;
}

function respaldar(array $c, string $destino, string $tipo): void
{
    $nombre = "iskali_{$tipo}_" . date('Ymd_His') . '.zip';
    $sql = tempnam(sys_get_temp_dir(), 'isd');
    $parcial = "{$destino}/{$nombre}.parcial";
    $listo = false;
    try {
        $salida = fopen($sql, 'wb');
        $filas = [];
        $completo = false;
        ejecutar_mysql($c, $c['bd'], 'mysqldump', ['--single-transaction', '--quick', '--skip-lock-tables', '--no-tablespaces',
            '--set-gtid-purged=OFF', '--triggers', '--hex-blob', '--skip-extended-insert', '--default-character-set=utf8mb4', $c['bd']['nombre']], null,
            function (string $l) use ($salida, &$filas, &$completo) {
                if (str_starts_with($l, 'CREATE TABLE `')) {
                    $filas[explode('`', $l)[1]] = 0;
                } elseif (str_starts_with($l, 'INSERT INTO `')) {
                    $filas[explode('`', $l, 3)[1]]++;
                } else {
                    // sin DEFINER para poder restaurar en otro servidor
                    $l = preg_replace('/DEFINER=`[^`]*`@`[^`]*`/', '', $l);
                    $completo = $completo || str_starts_with($l, '-- Dump completed');
                }
                fwrite($salida, $l);
            });
        fclose($salida);
        if (! $completo || ! $filas) {
            throw new RuntimeException('El volcado quedo incompleto.');
        }

        $pdo = conectar($c['bd'], $c['bd']['nombre']);
        $contar = fn (string $q) => (int) $pdo->query("SELECT COUNT(*) FROM information_schema.{$q} = DATABASE()")->fetchColumn();
        $m = ['fecha' => date('c'), 'tipo' => $tipo, 'base' => $c['bd']['nombre'], 'filas' => $filas,
            'vistas' => $contar('views WHERE table_schema'), 'disparadores' => $contar('triggers WHERE trigger_schema'),
            'sha256_sql' => hash_file('sha256', $sql), 'archivos' => []];

        $zip = new ZipArchive;
        if ($zip->open($parcial, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("No se puede escribir en {$destino}.");
        }
        $agregar = function (string $ruta, string $como) use ($zip, $c) {
            if (! $zip->addFile($ruta, $como) || ! $zip->setEncryptionName($como, ZipArchive::EM_AES_256, $c['clave'])) {
                throw new RuntimeException("No se pudo cifrar {$como}.");
            }
        };
        $agregar($sql, 'base.sql');
        $proyecto = rtrim($c['proyecto'], '/\\');
        foreach ($c['archivos'] as $rel) {
            $dir = "{$proyecto}/{$rel}";
            if (! is_dir($dir)) {
                continue;
            }
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $f) {
                $interno = 'archivos/' . $rel . '/' . str_replace('\\', '/', substr($f->getPathname(), strlen($dir) + 1));
                // los respaldos que genera la propia aplicacion no se meten dentro de este
                if (! $f->isFile() || $f->getFilename() === '.gitignore' || preg_match('/\.(sql|sql\.gz|zip)$/i', $interno)) {
                    continue;
                }
                $agregar($f->getPathname(), $interno);
                $m['archivos'][$interno] = hash_file('sha256', $f->getPathname());
            }
        }
        $zip->addFromString('manifiesto.json', json_encode($m, JSON_PRETTY_PRINT));
        $zip->setEncryptionName('manifiesto.json', ZipArchive::EM_AES_256, $c['clave']);
        if (! $zip->close()) {
            throw new RuntimeException('No se pudo cerrar el archivo cifrado (¿disco lleno?).');
        }

        $resumen = probar_restauracion($c, $parcial);
        $final = "{$destino}/{$nombre}";
        rename($parcial, $final);
        $listo = true;
    } finally {
        @unlink($sql);
        $listo || @unlink($parcial);
    }

    $sha = hash_file('sha256', $final);
    $copias = [];
    $errores = [];
    foreach ($c['copias_externas'] as $dir) {
        $copia = rtrim($dir, '/\\') . '/' . $nombre;
        if ((is_dir($dir) || @mkdir($dir, 0700, true)) && @copy($final, $copia) && hash_file('sha256', $copia) === $sha) {
            $copias[] = $copia;
        } else {
            $errores[] = "No se pudo copiar a {$dir}";
        }
    }
    foreach ($c['rclone'] as $remoto) {
        $p = proc_open(['rclone', 'copy', $final, $remoto], [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $t);
        $texto = is_resource($p) ? stream_get_contents($t[1]) : 'rclone no esta instalado';
        is_resource($p) && fclose($t[1]);
        if (is_resource($p) && proc_close($p) === 0) {
            $copias[] = $remoto;
        } else {
            $errores[] = "rclone {$remoto}: " . trim((string) $texto);
        }
    }
    if (! $c['copias_externas'] && ! $c['rclone']) {
        $errores[] = 'No hay ninguna copia externa configurada';
    }

    $tam = filesize($final);
    anotar($c, $nombre, $tipo, 'correcto', $tam, $sha, (bool) $copias, true, "Probado: {$resumen}");
    $texto = "Archivo: {$nombre} (" . number_format($tam / 1024, 1) . " KB)\nRestauracion probada: {$resumen}\nCopias externas: "
        . ($copias ? implode(', ', $copias) : 'NINGUNA') . ($errores ? "\nAtencion: " . implode('; ', $errores) : '');
    registro(str_replace("\n", ' | ', $texto));
    avisar($c, "Iskali: respaldo {$tipo} " . ($errores ? 'con advertencias' : 'correcto'), $texto);
}

/** Deja constancia en la tabla respaldos (la que ya muestra el sistema). */
function anotar(array $c, string $archivo, string $tipo, string $estado, int $tam, ?string $sha, bool $externa, bool $probado, string $obs): void
{
    try {
        conectar($c['bd'], $c['bd']['nombre'])->prepare('INSERT INTO respaldos (tipo_operacion, nombre_archivo, formato, nombre_bd, tamanio_bytes,
            observaciones, periodicidad, estado, cifrado, sha256, copia_externa, restauracion_probada_en)
            VALUES (\'EXPORTACION\', ?, \'ZIP\', ?, ?, ?, ?, ?, ?, ?, ?, IF(?, NOW(), NULL))')
            ->execute([$archivo, $c['bd']['nombre'], $tam, mb_substr($obs, 0, 255), $tipo, $estado, $estado === 'correcto' ? 1 : 0, $sha, $externa ? 1 : 0, $probado ? 1 : 0]);
    } catch (Throwable $e) {
        registro('No se pudo anotar en la tabla respaldos: ' . $e->getMessage());
    }
}

/** Borra los vencidos; siempre conserva el mas reciente de cada tipo. */
function purgar(array $c, string $destino): void
{
    foreach ($c['conservar_dias'] as $tipo => $dias) {
        if ($dias <= 0) {
            continue;
        }
        foreach (array_merge([$destino], $c['copias_externas']) as $dir) {
            $lista = glob(rtrim($dir, '/\\') . "/iskali_{$tipo}_*.zip") ?: [];
            sort($lista);
            array_pop($lista);
            foreach ($lista as $f) {
                if (fecha_de($f) < time() - $dias * 86400 && @unlink($f)) {
                    registro("Purgado: {$f}");
                }
            }
        }
    }
}
