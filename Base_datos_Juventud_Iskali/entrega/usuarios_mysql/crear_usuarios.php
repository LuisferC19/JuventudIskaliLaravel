<?php
// Crea los usuarios de MySQL con el minimo privilegio y contraseñas al azar.
// Uso:  php crear_usuarios.php [base=iskali] [admin=root]
// Pide la contraseña del administrador (en Laragon suele estar vacia: solo presione Enter).
// Las contraseñas nuevas se muestran UNA vez: guardelas. Volver a ejecutarlo las cambia.
declare(strict_types=1);

$base = $argv[1] ?? 'iskali';
$admin = $argv[2] ?? 'root';
if (! preg_match('/^[A-Za-z0-9_]{1,40}$/', $base)) {
    exit("Nombre de base no valido.\n");
}
echo "Contraseña de {$admin}: ";
$clave = rtrim((string) fgets(STDIN), "\r\n");
$pdo = new PDO('mysql:host=' . (getenv('DB_HOST') ?: '127.0.0.1') . ';port=' . (getenv('DB_PORT') ?: '3306') . ';charset=utf8mb4',
    $admin, $clave, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

$q = $pdo->prepare('SELECT table_name, table_type FROM information_schema.tables WHERE table_schema = ?');
$q->execute([$base]);
$objetos = $q->fetchAll(PDO::FETCH_KEY_PAIR);
if (! $objetos) {
    exit("La base {$base} no existe o esta vacia. Importe primero el SQL.\n");
}
$patron = str_replace('_', '\_', $base);

$reportes = ['v_inventario', 'v_campanas_avance', 'v_reporte_mensual', 'v_beneficiarios_por_comunidad',
    'v_ranking_voluntarios', 'v_web_puntos_acopio', 'v_web_banners', 'v_permisos_por_rol'];

$permisos = [
    // la aplicacion: lee y escribe datos; no puede cambiar la estructura ni tocar la bitacora
    'iskali_app' => array_map(fn ($t, $tipo) => ($t === 'bitacora' || $tipo === 'VIEW' ? 'SELECT' : 'SELECT, INSERT, UPDATE, DELETE')
        . " ON `{$base}`.`{$t}`", array_keys($objetos), $objetos),
    // solo para instalar cambios de estructura (migraciones)
    'iskali_migrador' => ["ALL PRIVILEGES ON `{$patron}`.*"],
    // respaldos: solo lectura, mas anotar el resultado
    'iskali_respaldo' => ["SELECT, SHOW VIEW, TRIGGER, LOCK TABLES ON `{$patron}`.*", "INSERT ON `{$base}`.`respaldos`",
        "ALL PRIVILEGES ON `{$patron}\\_prueba\\_restauracion`.*"],
    // consultas y graficas sin datos personales
    'iskali_reportes' => array_map(fn ($v) => "SELECT ON `{$base}`.`{$v}`", $reportes),
];

foreach ($permisos as $usuario => $lista) {
    $nueva = 'Is1-' . bin2hex(random_bytes(12));
    foreach (['localhost', '127.0.0.1'] as $host) {
        $u = "'{$usuario}'@'{$host}'";
        $pdo->exec("CREATE USER IF NOT EXISTS {$u} IDENTIFIED BY " . $pdo->quote($nueva));
        $pdo->exec("ALTER USER {$u} IDENTIFIED BY " . $pdo->quote($nueva));
        $pdo->exec("REVOKE ALL PRIVILEGES, GRANT OPTION FROM {$u}");
        foreach ($lista as $g) {
            $pdo->exec("GRANT {$g} TO {$u}");
        }
    }
    echo str_pad($usuario, 18) . $nueva . "\n";
}
echo "Listo. En .env use DB_USERNAME=iskali_app y su contraseña.\n";
