<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Catálogos de apoyo: roles, estados, tipos de servicio y de sistema, municipios. */
final class Catalogo
{
    public static function tiposServicio(): array
    {
        return Database::all('SELECT * FROM tipo_servicio WHERE activo = 1 ORDER BY id_tipo_servicio');
    }

    public static function tiposSistema(): array
    {
        return Database::all('SELECT * FROM tipo_sistema ORDER BY id_tipo_sistema');
    }

    public static function estados(): array
    {
        return Database::all('SELECT * FROM estado_solicitud ORDER BY orden');
    }

    public static function municipios(): array
    {
        return Database::all('SELECT * FROM municipio ORDER BY nombre');
    }

    public static function tiposEmpleado(): array
    {
        return Database::all('SELECT * FROM tipo_empleado ORDER BY id_tipo_empleado');
    }

    public static function idEstado(string $nombre): int
    {
        return (int) Database::val('SELECT id_estado FROM estado_solicitud WHERE nombre = ?', [$nombre]);
    }

    public static function idRol(string $nombre): int
    {
        return (int) Database::val('SELECT id_rol FROM rol WHERE nombre = ?', [$nombre]);
    }
}
