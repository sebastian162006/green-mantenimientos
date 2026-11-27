<?php
declare(strict_types=1);

/**
 * Crea el esquema y carga los catálogos.
 * Uso:  php database/instalar.php [--exportar]
 *   --exportar  escribe database/schema_mysql.sql y database/schema_sqlite.sql
 */
require __DIR__ . '/../app/bootstrap.php';

use App\Core\{Config, Database};

function esquema(string $driver): string
{
    $sql = file_get_contents(__DIR__ . '/schema.sql');
    if ($driver === 'mysql') {
        return str_replace('{{ENGINE}}', ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci', $sql);
    }
    return str_replace(['{{ENGINE}}', 'AUTO_INCREMENT'], ['', 'AUTOINCREMENT'], $sql);
}

if (in_array('--exportar', $argv, true)) {
    file_put_contents(__DIR__ . '/schema_mysql.sql', esquema('mysql'));
    file_put_contents(__DIR__ . '/schema_sqlite.sql', esquema('sqlite'));
    echo "Esquemas exportados.\n";
    exit(0);
}

$driver = Config::get('db.driver');
if ($driver === 'sqlite') {
    $ruta = Config::get('db.sqlite_path');
    if (is_file($ruta)) { unlink($ruta); }
}
$pdo = Database::pdo();
foreach (array_filter(array_map('trim', explode(';', esquema($driver)))) as $sentencia) {
    $pdo->exec($sentencia);
}
foreach (array_filter(array_map('trim', explode(";\n", file_get_contents(__DIR__ . '/datos_base.sql')))) as $s) {
    $s = trim(preg_replace('/^--.*$/m', '', $s));
    if ($s !== '') { $pdo->exec($s); }
}
echo "Base de datos instalada ($driver).\n";
