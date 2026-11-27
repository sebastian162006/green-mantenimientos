<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Buzón de salida simulado: escribe los mensajes en storage/mail/. En
 * producción se reemplaza por un envío SMTP (trabajo futuro, ver Tabla de
 * funcionalidades fuera de alcance).
 */
final class Mailer
{
    public static function send(string $para, string $asunto, string $cuerpo): string
    {
        $dir = __DIR__ . '/../../storage/mail';
        if (!is_dir($dir)) { mkdir($dir, 0775, true); }
        $archivo = $dir . '/' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.txt';
        file_put_contents($archivo, "Para: $para\nAsunto: $asunto\n\n$cuerpo\n");
        return $archivo;
    }
}
