<?php

namespace App\Services;

use App\Exceptions\InvalidBackupException;
use DateTimeImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;
use ZipArchive;

class RespaldoService
{
    private const TABLAS = [
        'roles',
        'permisos',
        'rol_permiso',
        'comunidades',
        'tipos_apoyo',
        'niveles_gamificacion',
        'insignias',
        'tipos_referencia_notif',
        'tipos_bien',
        'usuarios',
        'cms_ajustes',
        'cms_banners',
        'cms_publicaciones',
        'cms_ejes',
        'cms_hitos',
        'puntos_acopio',
        'cms_aliados',
        'actividad_inscripciones',
        'campamentos',
        'historial_accesos',
        'recuperacion_contrasena',
        'donadores',
        'donadores_fisicos',
        'donadores_morales',
        'donadores_grupos',
        'donador_insignias',
        'campanas',
        'avances_campana',
        'reconocimientos',
        'donaciones',
        'donaciones_especie',
        'inventario',
        'movimientos_inventario',
        'beneficiarios',
        'beneficiarios_fisicos',
        'beneficiarios_morales',
        'beneficiario_tipos_apoyo',
        'entregas',
        'voluntarios',
        'actividades',
        'asistencia_voluntarios',
        'asignaciones_voluntario',
        'bolsa_voluntario',
        'cat_premios',
        'canjes_premios',
        'movimientos_puntos',
        'penalizaciones_asistencia',
        'notificaciones',
        'respaldos',
    ];

    private const TABLAS_RETIRADAS = ['suscriptores_boletin'];

    private const MAX_ARCHIVE_BYTES = 209715200;

    private const MAX_EXPANDED_BYTES = 1073741824;

    private const FRAMEWORK_TABLES = [
        'cache', 'cache_locks', 'failed_jobs', 'job_batches', 'jobs',
        'migrations', 'password_reset_tokens', 'sessions', 'users',
    ];

    public function generar(string $tipo, ?int $usuarioId = null): array
    {
        if (! in_array($tipo, ['manual', 'semanal', 'maestro', 'prerestauracion'], true)) {
            throw new RuntimeException('El tipo de respaldo no es válido.');
        }
        $this->asegurarZlib();

        $directory = $this->directorioRespaldos();
        $filename = $this->nombreArchivo($tipo);
        $temporary = $directory.DIRECTORY_SEPARATOR.'.'.bin2hex(random_bytes(8)).'.tmp';
        $path = $directory.DIRECTORY_SEPARATOR.$filename;
        $gzip = gzopen($temporary, 'wb9');
        if ($gzip === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal del respaldo.');
        }

        try {
            $tables = $this->tablasDisponibles();
            $fecha = now()->toIso8601String();
            $this->escribirGzip($gzip, [
                '-- ISKALI BACKUP v2',
                '-- BASE: '.$this->nombreBaseDatos(),
                '-- FECHA: '.$fecha,
                '-- TIPO: '.$tipo,
                '-- TABLAS: '.count($tables),
                'SET FOREIGN_KEY_CHECKS=0;',
            ]);

            foreach ($tables as $table) {
                $quotedTable = $this->quoteIdentifier($table);
                $this->escribirGzip($gzip, ['DROP TABLE IF EXISTS '.$quotedTable.';']);
                if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                    $definition = DB::selectOne('SHOW CREATE TABLE '.$quotedTable);
                    $createSql = $definition?->{'Create Table'} ?? null;
                    if (! is_string($createSql) || $createSql === '') {
                        throw new RuntimeException("No se pudo obtener la definición de la tabla {$table}.");
                    }
                    $this->escribirGzip($gzip, [str_replace(["\r\n", "\r", "\n"], ' ', rtrim($createSql, ';')).';']);
                }

                $columns = array_values(array_diff(
                    Schema::getColumnListing($table),
                    $this->columnasGeneradas($table)
                ));
                if ($columns === []) {
                    continue;
                }
                $quotedColumns = implode(', ', array_map($this->quoteIdentifier(...), $columns));
                $batch = [];
                foreach (DB::table($table)->select($columns)->cursor() as $row) {
                    $values = [];
                    foreach ($columns as $column) {
                        $values[] = $this->valorSql($row->{$column});
                    }
                    $batch[] = '('.implode(', ', $values).')';
                    if (count($batch) === 200) {
                        $this->escribirGzip($gzip, [
                            'INSERT INTO '.$quotedTable.' ('.$quotedColumns.') VALUES '.implode(', ', $batch).';',
                        ]);
                        $batch = [];
                    }
                }
                if ($batch !== []) {
                    $this->escribirGzip($gzip, [
                        'INSERT INTO '.$quotedTable.' ('.$quotedColumns.') VALUES '.implode(', ', $batch).';',
                    ]);
                }
            }

            $this->escribirGzip($gzip, ['SET FOREIGN_KEY_CHECKS=1;', '-- FIN ISKALI BACKUP']);
        } catch (Throwable $exception) {
            gzclose($gzip);
            if (is_file($temporary)) {
                unlink($temporary);
            }
            throw $exception;
        }

        if (! gzclose($gzip)) {
            @unlink($temporary);
            throw new RuntimeException('No se pudo finalizar el archivo comprimido.');
        }
        $bytes = filesize($temporary);
        if ($bytes === false || $bytes === 0 || ! rename($temporary, $path)) {
            @unlink($temporary);
            throw new RuntimeException('No se pudo finalizar el archivo de respaldo.');
        }

        $hash = hash_file('sha256', $path);
        if ($hash === false) {
            @unlink($path);
            throw new RuntimeException('No se pudo verificar el archivo de respaldo.');
        }
        try {
            $this->registrarOperacion(
                'EXPORTACION',
                $filename,
                $bytes,
                $tipo === 'manual' ? $usuarioId : null,
                "Respaldo {$tipo}; SHA-256: {$hash}"
            );
        } catch (Throwable $exception) {
            @unlink($path);
            throw $exception;
        }

        return ['archivo' => $path, 'bytes' => $bytes];
    }

    public function importar(UploadedFile $archivo, ?int $usuarioId): array
    {
        if ($archivo->getSize() > self::MAX_ARCHIVE_BYTES) {
            throw new InvalidBackupException('El archivo supera el límite de 200 MB.');
        }

        $extension = strtolower($archivo->getClientOriginalExtension());
        if ($extension === 'zip') {
            return $this->importarZip($archivo, $usuarioId);
        }
        if (! str_ends_with(strtolower($archivo->getClientOriginalName()), '.sql.gz')) {
            throw new InvalidBackupException('El archivo debe ser un respaldo .sql.gz o .zip.');
        }

        $this->validarSqlGzip($archivo->getRealPath());
        $preRestauracion = $this->generar('prerestauracion', null);
        $filename = 'importacion-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(4)).'.sql.gz';
        $storedPath = $this->directorioRespaldos().DIRECTORY_SEPARATOR.$filename;
        if (! copy($archivo->getRealPath(), $storedPath)) {
            throw new RuntimeException('No se pudo guardar el archivo importado.');
        }

        try {
            Schema::disableForeignKeyConstraints();
            DB::transaction(function () use ($archivo): void {
                foreach (array_reverse($this->tablasDisponibles()) as $table) {
                    if ($table === 'respaldos') {
                        continue;
                    }
                    DB::table($table)->delete();
                }
                $this->ejecutarInsertsValidados($archivo->getRealPath());
            });
        } catch (Throwable $exception) {
            @unlink($storedPath);
            throw $exception;
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        try {
            $this->registrarOperacion(
                'IMPORTACION',
                basename($archivo->getClientOriginalName()),
                (int) $archivo->getSize(),
                $usuarioId,
                'Respaldo SQL.GZ importado; pre-restauración: '.basename($preRestauracion['archivo'])
            );
            $this->registrarPreRestauracion($preRestauracion);
        } catch (Throwable $exception) {
            throw new RuntimeException('Los datos se restauraron, pero no se pudo completar el historial de la operación.', previous: $exception);
        }

        return ['archivo' => $storedPath, 'bytes' => (int) $archivo->getSize()];
    }

    public function purgar(int $dias = 365): int
    {
        if ($dias < 0) {
            throw new RuntimeException('Los días de retención no pueden ser negativos.');
        }

        $directory = $this->directorioRespaldos();
        $threshold = now()->subDays($dias)->startOfDay();
        $deleted = 0;
        foreach (glob($directory.DIRECTORY_SEPARATOR.'respaldo-semanal-*.sql.gz') ?: [] as $path) {
            $filename = basename($path);
            if (! preg_match('/^respaldo-semanal-(\d{8}-\d{6})\.sql\.gz$/', $filename, $matches)) {
                continue;
            }
            $date = DateTimeImmutable::createFromFormat('!Ymd-His', $matches[1]);
            $errors = DateTimeImmutable::getLastErrors();
            if ($date === false
                || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
                || $date->format('Ymd-His') !== $matches[1]) {
                continue;
            }
            $fecha = Carbon::instance($date);
            if ($fecha->greaterThanOrEqualTo($threshold)) {
                continue;
            }
            if (! unlink($path)) {
                throw new RuntimeException("No se pudo eliminar el respaldo vencido {$filename}.");
            }
            $registros = DB::table('respaldos')->where('nombre_archivo', $filename)->get(['id', 'observaciones']);
            foreach ($registros as $respaldo) {
                $sufijo = ' · PURGADO por retención';
                $observaciones = mb_substr(
                    trim((string) $respaldo->observaciones),
                    0,
                    255 - mb_strlen($sufijo)
                ).$sufijo;
                DB::table('respaldos')->where('id', $respaldo->id)->update([
                    'observaciones' => $observaciones,
                ]);
            }
            $deleted++;
        }

        return $deleted;
    }

    public function historial(int $limite = 50): array
    {
        if (! Schema::hasTable('respaldos')) {
            return [];
        }

        return DB::table('respaldos as r')
            ->leftJoin('usuarios as u', 'u.id_usuario', '=', 'r.usuario_id')
            ->orderByDesc('r.fechayhora')
            ->limit($limite)
            ->select(['r.*', 'u.nombre as nombre_usuario', 'u.apellido as apellido_usuario'])
            ->get()
            ->map(fn ($row): array => (array) $row)
            ->all();
    }

    public function datosPanel(): array
    {
        $registros = DB::table('respaldos')
            ->where('tipo_operacion', 'EXPORTACION')
            ->where(function ($query): void {
                $query->where('nombre_archivo', 'like', 'respaldo-semanal-%')
                    ->orWhere('nombre_archivo', 'like', 'respaldo-maestro-%');
            })
            ->where('observaciones', 'not like', '%PURGADO por retención%')
            ->orderByDesc('fechayhora')
            ->get(['nombre_archivo', 'fechayhora']);
        $ultimoMaestro = DB::table('respaldos')
            ->where('nombre_archivo', 'like', 'respaldo-maestro-%')
            ->orderByDesc('fechayhora')
            ->value('fechayhora');
        $actual = now();
        $diasAlDomingo = (7 - $actual->dayOfWeek) % 7;
        $proximoDomingo = $actual->copy()->addDays($diasAlDomingo)->setTime(2, 0);
        if ($proximoDomingo->lessThanOrEqualTo($actual)) {
            $proximoDomingo->addWeek();
        }
        $proximoMaestro = $actual->copy()->setMonth(12)->setDay(31)->startOfDay();
        if ($proximoMaestro->lessThanOrEqualTo($actual)) {
            $proximoMaestro->addYear();
        }

        return [
            'proximo_semanal' => $proximoDomingo,
            'ultimo_automatico' => $registros->first(),
            'retencion_dias' => (int) config('iskali.respaldos.retencion_dias', 365),
            'ultimo_maestro' => $ultimoMaestro,
            'proximo_maestro' => $proximoMaestro,
        ];
    }

    public function nombreBaseDatos(): string
    {
        return (string) config('database.connections.'.config('database.default').'.database', '');
    }

    private function validarSqlGzip(string $path): void
    {
        $this->asegurarZlib();
        $gzip = gzopen($path, 'rb');
        if ($gzip === false) {
            throw new InvalidBackupException('No se pudo abrir el respaldo comprimido.');
        }
        $lineNumber = 0;
        $expanded = 0;
        $header = [];
        $finalSeen = false;
        $allowed = $this->tablasDisponibles();
        try {
            while (($line = gzgets($gzip)) !== false) {
                $expanded += strlen($line);
                if ($expanded > self::MAX_EXPANDED_BYTES) {
                    throw new InvalidBackupException('El contenido descomprimido excede el límite permitido.');
                }
                $lineNumber++;
                $line = rtrim($line, "\r\n");
                if ($lineNumber <= 5) {
                    $header[] = $line;

                    continue;
                }
                if ($lineNumber === 6 && $line !== 'SET FOREIGN_KEY_CHECKS=0;') {
                    throw new InvalidBackupException('Falta la instrucción inicial de integridad del respaldo.');
                }
                if ($finalSeen) {
                    throw new InvalidBackupException('El respaldo contiene contenido después de su marca final.');
                }
                if ($line === '') {
                    continue;
                }
                if ($line === '-- FIN ISKALI BACKUP') {
                    $finalSeen = true;

                    continue;
                }
                if (str_starts_with($line, '--')) {
                    continue;
                }
                if (preg_match('/^SET FOREIGN_KEY_CHECKS\s*=\s*[01];$/i', $line)) {
                    continue;
                }
                if (preg_match('/^DROP TABLE IF EXISTS\s+`([A-Za-z0-9_]+)`;$/i', $line, $match)) {
                    if ($this->esTablaRetirada($match[1])) {
                        continue;
                    }
                    $this->validarTablaPermitida($match[1], $allowed);

                    continue;
                }
                if (preg_match('/^CREATE TABLE\s+`([A-Za-z0-9_]+)`/i', $line, $match)) {
                    if ($this->esTablaRetirada($match[1])) {
                        continue;
                    }
                    $this->validarTablaPermitida($match[1], $allowed);
                    $this->validarSentenciaUnica($line);

                    continue;
                }
                if (preg_match('/^INSERT INTO\s+`([A-Za-z0-9_]+)`\s*\((.+)\)\s+VALUES\s+(.+);$/i', $line, $match)) {
                    if ($this->esTablaRetirada($match[1])) {
                        continue;
                    }
                    $this->validarTablaPermitida($match[1], $allowed);
                    $this->validarColumnasInsert($match[1], $match[2]);
                    $this->validarSentenciaUnica($line);

                    continue;
                }
                throw new InvalidBackupException("El respaldo contiene una sentencia no permitida (línea {$lineNumber}).");
            }
        } finally {
            gzclose($gzip);
        }

        if (($header[0] ?? null) !== '-- ISKALI BACKUP v2'
            || ! isset($header[1], $header[2], $header[3], $header[4])
            || ! str_starts_with($header[1], '-- BASE: ')
            || ! str_starts_with($header[2], '-- FECHA: ')
            || ! preg_match('/^-- TIPO: (manual|semanal|maestro|prerestauracion)$/', $header[3])
            || ! preg_match('/^-- TABLAS: \d+$/', $header[4])
            || $lineNumber < 6
            || ! $finalSeen) {
            throw new InvalidBackupException('El encabezado o el cierre del respaldo no son válidos.');
        }
    }

    private function ejecutarInsertsValidados(string $path): void
    {
        $gzip = gzopen($path, 'rb');
        if ($gzip === false) {
            throw new InvalidBackupException('No se pudo abrir el respaldo para restaurarlo.');
        }
        try {
            while (($line = gzgets($gzip)) !== false) {
                $line = rtrim($line, "\r\n");
                if (preg_match('/^INSERT INTO\s+`([A-Za-z0-9_]+)`/i', $line, $match)) {
                    if ($this->esTablaRetirada($match[1])) {
                        continue;
                    }
                    $this->validarTablaPermitida($match[1], $this->tablasDisponibles());
                    if ($match[1] !== 'respaldos') {
                        DB::unprepared($line);
                    }
                }
            }
        } finally {
            gzclose($gzip);
        }
    }

    private function validarSentenciaUnica(string $line): void
    {
        if (! str_ends_with($line, ';')) {
            throw new InvalidBackupException('El respaldo contiene una sentencia incompleta.');
        }
        $quote = null;
        $escapedBackslash = in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);
        $last = strlen($line) - 1;
        for ($index = 0; $index < $last; $index++) {
            $character = $line[$index];
            if ($quote !== null) {
                if ($character === '\\' && $escapedBackslash && $quote !== '`') {
                    $index++;

                    continue;
                }
                if ($character === $quote) {
                    if (($line[$index + 1] ?? null) === $quote) {
                        $index++;

                        continue;
                    }
                    $quote = null;
                }

                continue;
            }
            if ($character === "'" || $character === '"' || $character === '`') {
                $quote = $character;
            } elseif ($character === ';') {
                throw new InvalidBackupException('El respaldo contiene más de una sentencia por línea.');
            }
        }
        if ($quote !== null) {
            throw new InvalidBackupException('El respaldo contiene una cadena SQL incompleta.');
        }
    }

    private function importarZip(UploadedFile $archivo, ?int $usuarioId): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('La extensión ZIP de PHP es necesaria para importar respaldos antiguos.');
        }
        $zip = new ZipArchive;
        if ($zip->open($archivo->getRealPath()) !== true) {
            throw new InvalidBackupException('El archivo ZIP no es válido o está dañado.');
        }
        try {
            $names = [];
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $names[] = $zip->getNameIndex($index);
                $stat = $zip->statIndex($index);
                if (! is_array($stat) || $stat['size'] > self::MAX_EXPANDED_BYTES) {
                    throw new InvalidBackupException('El contenido descomprimido del ZIP excede el límite permitido.');
                }
            }
            if ($names === ['backup.json']) {
                $json = $zip->getFromName('backup.json');
                $payload = is_string($json) ? json_decode($json, true) : null;
                if (! is_array($payload)
                    || ($payload['format'] ?? null) !== 'juventud-iskali-backup'
                    || ($payload['version'] ?? null) !== 1) {
                    throw new InvalidBackupException('El manifiesto del ZIP no es compatible.');
                }
                $tables = $payload['tables'] ?? null;
            } elseif (count($names) === 2 && in_array('data.json', $names, true) && in_array('manifest.json', $names, true)) {
                $json = $zip->getFromName('data.json');
                $manifestJson = $zip->getFromName('manifest.json');
                $payload = is_string($json) ? json_decode($json, true) : null;
                $manifest = is_string($manifestJson) ? json_decode($manifestJson, true) : null;
                $this->validarFirmaZip($payload, $manifest, (string) $json);
                $tables = $payload['tables'] ?? null;
            } else {
                throw new InvalidBackupException('El ZIP no tiene la estructura de los respaldos antiguos de Iskali.');
            }
        } catch (Throwable $exception) {
            $zip->close();
            if ($exception instanceof InvalidBackupException) {
                throw $exception;
            }
            throw new InvalidBackupException('El respaldo ZIP contiene JSON inválido.', previous: $exception);
        }
        $zip->close();
        if (! is_array($tables)) {
            throw new InvalidBackupException('El respaldo ZIP no contiene datos de tablas válidos.');
        }
        $this->validarDatosZip($tables);

        $preRestauracion = $this->generar('prerestauracion', null);
        $storedPath = $this->directorioRespaldos().DIRECTORY_SEPARATOR.'importacion-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(3)).'.zip';
        if (! copy($archivo->getRealPath(), $storedPath)) {
            throw new RuntimeException('No se pudo guardar el archivo ZIP importado.');
        }
        Schema::disableForeignKeyConstraints();
        try {
            DB::transaction(function () use ($tables): void {
                foreach (array_reverse($this->tablasDisponibles()) as $table) {
                    if (array_key_exists($table, $tables)) {
                        DB::table($table)->delete();
                    }
                }
                foreach ($this->tablasDisponibles() as $table) {
                    $generated = $this->columnasGeneradas($table);
                    $rowsForTable = array_map(
                        static fn (array $row): array => array_map(
                            static fn (mixed $value): mixed => is_array($value)
                                ? json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)
                                : $value,
                            array_diff_key($row, array_flip($generated))
                        ),
                        $tables[$table] ?? []
                    );
                    foreach (array_chunk($rowsForTable, 200) as $rows) {
                        if ($rows !== []) {
                            DB::table($table)->insert($rows);
                        }
                    }
                }
            });
        } catch (Throwable $exception) {
            @unlink($storedPath);
            throw $exception;
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $this->registrarPreRestauracion($preRestauracion);
        $this->registrarOperacion(
            'IMPORTACION',
            basename($storedPath),
            (int) $archivo->getSize(),
            $usuarioId,
            'Respaldo ZIP antiguo importado; pre-restauración: '.basename($preRestauracion['archivo'])
        );

        return ['archivo' => $storedPath, 'bytes' => (int) $archivo->getSize()];
    }

    private function validarFirmaZip(mixed $payload, mixed $manifest, string $json): void
    {
        if (! is_array($payload) || ! is_array($manifest)
            || ($manifest['version'] ?? null) !== 1
            || ($payload['version'] ?? null) !== 1
            || ($payload['database'] ?? null) !== $this->nombreBaseDatos()) {
            throw new InvalidBackupException('El manifiesto del ZIP no es compatible.');
        }
        $hash = hash('sha256', $json);
        $database = $this->nombreBaseDatos();
        $key = (string) config('app.key');
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7), true) ?: '';
        }
        $signature = hash_hmac('sha256', $database."\0".$hash, $key);
        if ($key === '' || ($manifest['database'] ?? null) !== $database
            || ($manifest['sha256'] ?? null) !== $hash
            || ! is_string($manifest['signature'] ?? null)
            || ! hash_equals($signature, $manifest['signature'])) {
            throw new InvalidBackupException('La firma del respaldo ZIP no es válida.');
        }
    }

    private function validarDatosZip(array $tables): void
    {
        $allowed = $this->tablasDisponibles();
        foreach ($tables as $table => $rows) {
            $this->validarTablaPermitida((string) $table, $allowed);
            if (! is_array($rows)) {
                throw new InvalidBackupException("Los datos ZIP de {$table} no son válidos.");
            }
            $columns = Schema::getColumnListing($table);
            foreach ($rows as $row) {
                if (! is_array($row) || array_is_list($row) || array_diff(array_keys($row), $columns) !== []) {
                    throw new InvalidBackupException("Los datos ZIP de {$table} contienen columnas no permitidas.");
                }
            }
        }
    }

    private function tablasDisponibles(): array
    {
        return array_values(array_filter(
            self::TABLAS,
            fn (string $table): bool => ! in_array($table, self::FRAMEWORK_TABLES, true)
                && Schema::hasTable($table)
        ));
    }

    private function columnasGeneradas(string $table): array
    {
        $driver = DB::connection()->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $columns = DB::select('SHOW COLUMNS FROM '.$this->quoteIdentifier($table));

            return array_values(array_map(
                fn ($column): string => $column->Field,
                array_filter($columns, fn ($column): bool => str_contains(strtoupper((string) $column->Extra), 'GENERATED'))
            ));
        }
        if ($driver === 'sqlite') {
            return array_values(array_map(
                fn ($column): string => $column->name,
                array_filter(
                    DB::select('PRAGMA table_xinfo('.$this->quoteIdentifier($table).')'),
                    fn ($column): bool => in_array((int) $column->hidden, [2, 3], true)
                )
            ));
        }

        return [];
    }

    private function valorSql(mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        $quoted = DB::connection()->getPdo()->quote((string) $value);
        if ($quoted === false) {
            throw new RuntimeException('No se pudo escapar un valor SQL del respaldo.');
        }

        return str_replace(["\r", "\n"], ['\\r', '\\n'], $quoted);
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '`'.str_replace('`', '``', $identifier).'`';
    }

    private function validarTablaPermitida(string $table, array $allowed): void
    {
        if (! in_array($table, $allowed, true)) {
            throw new InvalidBackupException("La tabla {$table} no está permitida en el respaldo.");
        }
    }

    private function esTablaRetirada(string $table): bool
    {
        return in_array($table, self::TABLAS_RETIRADAS, true);
    }

    private function validarColumnasInsert(string $table, string $columns): void
    {
        preg_match_all('/`([A-Za-z0-9_]+)`/', $columns, $matches);
        $columnsFound = $matches[1];
        $normalized = preg_replace('/`[A-Za-z0-9_]+`/', '', $columns);
        if ($columnsFound === []
            || trim((string) $normalized, " \t,") !== ''
            || array_diff($columnsFound, array_values(array_diff(
                Schema::getColumnListing($table),
                $this->columnasGeneradas($table)
            ))) !== []) {
            throw new InvalidBackupException("El respaldo contiene columnas no permitidas en {$table}.");
        }
    }

    private function nombreArchivo(string $tipo): string
    {
        if ($tipo === 'maestro') {
            return 'respaldo-maestro-'.now()->format('Y').'.sql.gz';
        }
        if ($tipo === 'prerestauracion') {
            return 'respaldo-prerestauracion-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(3)).'.sql.gz';
        }

        return 'respaldo-'.$tipo.'-'.now()->format('Ymd-His').'.sql.gz';
    }

    private function escribirGzip($gzip, array $lines): void
    {
        foreach ($lines as $line) {
            if (str_contains($line, "\n") || str_contains($line, "\r")) {
                throw new RuntimeException('Una sentencia SQL contiene saltos de línea no permitidos.');
            }
            if (gzwrite($gzip, $line."\n") !== strlen($line) + 1) {
                throw new RuntimeException('No se pudo escribir completamente el respaldo comprimido.');
            }
        }
    }

    private function registrarPreRestauracion(array $preRestauracion): void
    {
        $filename = basename($preRestauracion['archivo']);
        if (DB::table('respaldos')->where('nombre_archivo', $filename)->exists()) {
            return;
        }

        $this->registrarOperacion(
            'EXPORTACION',
            $filename,
            $preRestauracion['bytes'],
            null,
            'Respaldo de seguridad prerestauracion.'
        );
    }

    private function directorioRespaldos(): string
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory('respaldos');
        $directory = $disk->path('respaldos');
        if (! is_dir($directory) || ! is_writable($directory) || is_link($directory)) {
            throw new RuntimeException('El directorio privado de respaldos no es accesible.');
        }
        $realDirectory = realpath($directory);
        $root = realpath(storage_path('app'));
        if ($realDirectory === false || $root === false
            || ! str_starts_with(strtolower(str_replace('\\', '/', $realDirectory).'/'), strtolower(str_replace('\\', '/', $root).'/'))) {
            throw new RuntimeException('El directorio de respaldos debe permanecer dentro del almacenamiento privado.');
        }

        return $realDirectory;
    }

    private function registrarOperacion(
        string $tipo,
        string $filename,
        int $bytes,
        ?int $usuarioId,
        string $observaciones
    ): void {
        if (! Schema::hasTable('respaldos')) {
            throw new RuntimeException('No existe la tabla de historial de respaldos.');
        }
        if ($usuarioId !== null && Schema::hasTable('usuarios')
            && ! DB::table('usuarios')->where('id_usuario', $usuarioId)->exists()) {
            $usuarioId = null;
        }
        DB::table('respaldos')->insert([
            'tipo_operacion' => $tipo,
            'nombre_archivo' => $filename,
            'formato' => 'SQL.GZ',
            'nombre_bd' => $this->nombreBaseDatos(),
            'tamanio_bytes' => max(0, $bytes),
            'usuario_id' => $usuarioId,
            'observaciones' => mb_substr($observaciones, 0, 255),
        ]);
    }

    private function asegurarZlib(): void
    {
        if (! function_exists('gzopen') || ! function_exists('gzgets')) {
            throw new RuntimeException('La extensión zlib de PHP es necesaria para administrar respaldos .sql.gz.');
        }
    }
}
