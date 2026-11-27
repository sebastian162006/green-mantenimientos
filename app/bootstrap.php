<?php
declare(strict_types=1);

if (defined('APP_ARRANCADA')) {
    return;
}
define('APP_ARRANCADA', true);

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require __DIR__ . '/Core/helpers.php';

date_default_timezone_set(\App\Core\Config::get('timezone', 'America/Bogota'));
mb_internal_encoding('UTF-8');
