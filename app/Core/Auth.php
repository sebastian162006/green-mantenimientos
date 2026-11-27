<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Autenticación y control de acceso por rol. Las contraseñas se guardan con
 * password_hash (bcrypt) y nunca en texto plano. Tras cinco intentos fallidos
 * la cuenta se bloquea por quince minutos.
 */
final class Auth
{
    public static function check(): bool
    {
        return isset($_SESSION['uid']);
    }

    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }
        static $cache = [];
        $id = (int) $_SESSION['uid'];
        if (!isset($cache[$id])) {
            $cache[$id] = Database::one(
                'SELECT u.id_usuario, u.correo, u.id_rol, u.id_cliente, u.id_empleado, u.activo, r.nombre AS rol,
                        COALESCE(e.nombres, c.nombres) AS nombres, COALESCE(e.apellidos, c.apellidos) AS apellidos
                 FROM usuario u
                 JOIN rol r ON r.id_rol = u.id_rol
                 LEFT JOIN empleado e ON e.id_empleado = u.id_empleado
                 LEFT JOIN cliente c ON c.id_cliente = u.id_cliente
                 WHERE u.id_usuario = ?',
                [$id]
            );
        }
        if (!$cache[$id] || !(int) $cache[$id]['activo']) {
            unset($_SESSION['uid']);
            return null;
        }
        return $cache[$id];
    }

    /** @return array{ok:bool,error:?string} */
    public static function attempt(string $correo, string $clave): array
    {
        $u = Database::one('SELECT * FROM usuario WHERE correo = ?', [mb_strtolower($correo)]);
        $max = (int) Config::get('seguridad.max_intentos', 5);
        $bloqueoMin = (int) Config::get('seguridad.bloqueo_minutos', 15);

        if ($u && $u['bloqueado_hasta'] && $u['bloqueado_hasta'] > Database::now()) {
            Auditoria::log('login_bloqueado', 'usuario', (int) $u['id_usuario']);
            return ['ok' => false, 'error' => "Cuenta bloqueada temporalmente por intentos fallidos. Intente de nuevo en $bloqueoMin minutos."];
        }
        $valida = $u && (int) $u['activo'] === 1 && password_verify($clave, $u['clave_hash']);
        if (!$valida) {
            // Hash ficticio para que el tiempo de respuesta no revele si el usuario existe.
            if (!$u) { password_verify($clave, '$2y$10$usesomesillystringforsalt$1234567890123456789012345678901'); }
            if ($u) {
                $n = (int) $u['intentos_fallidos'] + 1;
                $datos = ['intentos_fallidos' => $n];
                if ($n >= $max) {
                    $datos['bloqueado_hasta'] = date('Y-m-d H:i:s', time() + $bloqueoMin * 60);
                    $datos['intentos_fallidos'] = 0;
                }
                Database::update('usuario', $datos, 'id_usuario = ?', [$u['id_usuario']]);
            }
            Auditoria::log('login_fallido', 'usuario', $u ? (int) $u['id_usuario'] : null, 'correo=' . mb_substr($correo, 0, 80));
            return ['ok' => false, 'error' => 'Correo o contraseña incorrectos.'];
        }
        Database::update('usuario', ['intentos_fallidos' => 0, 'bloqueado_hasta' => null, 'ultimo_acceso' => Database::now()], 'id_usuario = ?', [$u['id_usuario']]);
        Session::regenerate();
        $_SESSION['uid'] = (int) $u['id_usuario'];
        Auditoria::log('login', 'usuario', (int) $u['id_usuario']);
        return ['ok' => true, 'error' => null];
    }

    public static function logout(): void
    {
        if (self::check()) {
            Auditoria::log('logout', 'usuario', (int) $_SESSION['uid']);
        }
        Session::destroy();
    }

    public static function hash(string $clave): string
    {
        return password_hash($clave, PASSWORD_BCRYPT, ['cost' => 10]);
    }
}
