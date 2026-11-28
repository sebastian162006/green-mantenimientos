<?php
declare(strict_types=1);

/**
 * Configuración de la aplicación. Los valores sensibles se leen de variables
 * de entorno (o del archivo .env) y no se versionan.
 */
return [
    'app_name'  => 'Green Mantenimientos',
    'empresa'   => 'Green Mantenimientos & Servicios Ambientales S.A.S.',
    'nit'       => '901.657.098-1',
    // Datos de contacto tomados de la orden de servicio física de la empresa.
    'direccion' => 'Cra. 71 # 74-65',
    'ciudad'    => 'Medellín - Antioquia',
    'celular'   => '317 363 35 52',
    'pbx'       => '604 444 13 97',
    'timezone'  => 'America/Bogota',
    'debug'     => getenv('APP_DEBUG') === '1',
    'db' => [
        // 'mysql' en producción; 'sqlite' para pruebas automatizadas locales.
        'driver'      => getenv('DB_DRIVER') ?: 'mysql',
        'host'        => getenv('DB_HOST') ?: '127.0.0.1',
        'port'        => (int) (getenv('DB_PORT') ?: 3306),
        'name'        => getenv('DB_NAME') ?: 'green_solicitudes',
        'user'        => getenv('DB_USER') ?: 'root',
        'pass'        => getenv('DB_PASS') ?: '',
        'sqlite_path' => getenv('DB_SQLITE') ?: __DIR__ . '/../storage/green.sqlite',
    ],
    'seguridad' => [
        'clave_min'          => 8,
        'max_intentos'       => 5,
        'bloqueo_minutos'    => 15,
        'token_horas'        => 1,
        'sesion_minutos'     => 60,
    ],
];
