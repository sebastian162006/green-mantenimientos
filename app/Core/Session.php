<?php
declare(strict_types=1);

namespace App\Core;

/** Sesión con cookie HttpOnly y SameSite; expira por inactividad. */
final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $minutos = (int) Config::get('seguridad.sesion_minutos', 60);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) ($minutos * 60));
        session_name('GREENSESS');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']),
        ]);
        session_start();
        $ahora = time();
        if (isset($_SESSION['_ultima']) && $ahora - $_SESSION['_ultima'] > $minutos * 60) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        $_SESSION['_ultima'] = $ahora;
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
            session_destroy();
        }
    }

    public static function flash(string $tipo, string $mensaje): void
    {
        $_SESSION['_flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
    }

    public static function pullFlash(): array
    {
        $f = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $f;
    }

    public static function old(array $data): void
    {
        $_SESSION['_old_raw'] = $data;
    }

    public static function pullOld(): array
    {
        $o = $_SESSION['_old_raw'] ?? [];
        unset($_SESSION['_old_raw']);
        return $o;
    }
}
