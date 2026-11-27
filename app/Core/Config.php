<?php
declare(strict_types=1);

namespace App\Core;

/** Acceso de solo lectura a la configuración (config/config.php). */
final class Config
{
    private static ?array $data = null;

    public static function get(string $key, mixed $default = null): mixed
    {
        if (self::$data === null) {
            self::$data = require __DIR__ . '/../../config/config.php';
            $env = __DIR__ . '/../../.env';
            if (is_file($env)) {
                foreach (file($env, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                    if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
                        continue;
                    }
                    [$k, $v] = array_map('trim', explode('=', $line, 2));
                    if (getenv($k) === false) {
                        putenv("$k=$v");
                    }
                }
                self::$data = require __DIR__ . '/../../config/config.php';
            }
        }
        $value = self::$data;
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }
        return $value;
    }
}
