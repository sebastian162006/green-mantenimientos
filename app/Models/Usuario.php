<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\{Auth, Database};

final class Usuario
{
    public static function porCorreo(string $correo): ?array
    {
        return Database::one('SELECT * FROM usuario WHERE correo = ?', [mb_strtolower($correo)]);
    }

    public static function crear(string $correo, string $clave, string $rol, ?int $idCliente = null, ?int $idEmpleado = null): int
    {
        return Database::insert('usuario', [
            'correo'     => mb_strtolower($correo),
            'clave_hash' => Auth::hash($clave),
            'id_rol'     => Catalogo::idRol($rol),
            'id_cliente' => $idCliente,
            'id_empleado' => $idEmpleado,
            'activo'     => 1,
            'creado_en'  => Database::now(),
        ]);
    }

    public static function cambiarClave(int $idUsuario, string $clave): void
    {
        Database::update('usuario', ['clave_hash' => Auth::hash($clave), 'intentos_fallidos' => 0, 'bloqueado_hasta' => null], 'id_usuario = ?', [$idUsuario]);
    }

    public static function crearToken(int $idUsuario): string
    {
        $token = bin2hex(random_bytes(32));
        Database::insert('token_recuperacion', [
            'id_usuario' => $idUsuario,
            'token_hash' => hash('sha256', $token),
            'expira_en'  => date('Y-m-d H:i:s', time() + 3600),
            'usado'      => 0,
            'creado_en'  => Database::now(),
        ]);
        return $token;
    }

    /** Devuelve el id de usuario si el token existe, no se usó y no expiró. */
    public static function validarToken(string $token): ?array
    {
        return Database::one(
            'SELECT * FROM token_recuperacion WHERE token_hash = ? AND usado = 0 AND expira_en > ?',
            [hash('sha256', $token), Database::now()]
        );
    }

    public static function consumirToken(int $idToken): void
    {
        Database::update('token_recuperacion', ['usado' => 1], 'id_token = ?', [$idToken]);
    }
}
