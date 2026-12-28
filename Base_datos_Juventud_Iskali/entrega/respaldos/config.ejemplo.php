<?php
// Copie este archivo como config.php (NO lo suba a GitHub) y ajuste los valores.
// El mismo programa funciona en Laragon (Windows) y en un VPS (Linux): solo cambia este archivo.
return [
    'zona_horaria' => 'America/Mexico_City',

    // Carpeta del proyecto Laravel: de su .env se leen la base de datos y el correo.
    'proyecto' => 'C:/laragon/www/juventudiskalilaravel',

    // Contraseña del cifrado (minimo 12 caracteres). Guardela TAMBIEN fuera de esta
    // computadora: sin ella los respaldos no se pueden abrir.
    'clave' => getenv('ISKALI_RESPALDO_CLAVE') ?: '',

    'destino' => __DIR__ . '/copias',          // copia local
    'copias_externas' => [
        // 'C:/Users/SU_USUARIO/OneDrive/RespaldosIskali',   // carpeta sincronizada con la nube
    ],
    'rclone' => [
        // 'drive:RespaldosIskali',                          // requiere tener rclone configurado
    ],

    // Carpetas de archivos (relativas al proyecto) que se guardan junto con la base
    'archivos' => ['storage/app/private', 'storage/app/public'],

    'correo_avisos' => ['superadmin@ejemplo.org'],

    // Usuario de MySQL para leer la base. null = el del .env
    'bd' => null,          // ['usuario' => 'iskali_respaldo', 'clave' => '...']
    // Usuario para probar la restauracion (debe poder crear bases y disparadores). null = el del .env
    'bd_restaurar' => null, // ['usuario' => 'root', 'clave' => '...']

    // Carpeta de mysqldump/mysql. null = se busca en el PATH y en C:/laragon/bin/mysql
    'mysql_bin' => null,

    // Dias que se conserva cada tipo (0 = para siempre)
    'conservar_dias' => ['semanal' => 365, 'mensual' => 730, 'anual' => 0, 'manual' => 30],
];
