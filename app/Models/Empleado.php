<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Empleado
{
    public static function buscar(string $q, string $tipo): array
    {
        $where = ['1=1'];
        $p = [];
        if ($q !== '') {
            $where[] = '(e.nombres LIKE ? OR e.apellidos LIKE ? OR e.documento LIKE ? OR e.correo LIKE ?)';
            $like = '%' . $q . '%';
            array_push($p, $like, $like, $like, $like);
        }
        if ($tipo !== '') { $where[] = 'e.id_tipo_empleado = ?'; $p[] = (int) $tipo; }
        return Database::all(
            'SELECT e.*, t.nombre AS tipo, (SELECT COUNT(*) FROM usuario u WHERE u.id_empleado = e.id_empleado) AS tiene_acceso
             FROM empleado e JOIN tipo_empleado t ON t.id_tipo_empleado = e.id_tipo_empleado
             WHERE ' . implode(' AND ', $where) . ' ORDER BY e.nombres, e.apellidos',
            $p
        );
    }

    public static function tecnicosActivos(): array
    {
        return Database::all(
            "SELECT e.id_empleado, e.nombres, e.apellidos,
                    (SELECT COUNT(*) FROM solicitud s WHERE s.id_tecnico = e.id_empleado
                       AND s.id_estado IN (SELECT id_estado FROM estado_solicitud WHERE es_final = 0)) AS carga
             FROM empleado e JOIN tipo_empleado t ON t.id_tipo_empleado = e.id_tipo_empleado
             WHERE e.activo = 1 AND t.nombre = 'Técnico' ORDER BY e.nombres"
        );
    }

    public static function encontrar(int $id): ?array
    {
        return Database::one('SELECT e.*, t.nombre AS tipo FROM empleado e JOIN tipo_empleado t ON t.id_tipo_empleado = e.id_tipo_empleado WHERE e.id_empleado = ?', [$id]);
    }

    public static function crear(array $d): int
    {
        return Database::insert('empleado', [
            'documento' => $d['documento'],
            'nombres' => $d['nombres'],
            'apellidos' => $d['apellidos'],
            'telefono' => preg_replace('/[\s\-().]/', '', $d['telefono']),
            'correo' => mb_strtolower($d['correo']),
            'id_tipo_empleado' => (int) $d['id_tipo_empleado'],
            'activo' => 1,
            'creado_en' => Database::now(),
        ]);
    }

    public static function actualizar(int $id, array $d): void
    {
        Database::update('empleado', [
            'documento' => $d['documento'],
            'nombres' => $d['nombres'],
            'apellidos' => $d['apellidos'],
            'telefono' => preg_replace('/[\s\-().]/', '', $d['telefono']),
            'correo' => mb_strtolower($d['correo']),
            'id_tipo_empleado' => (int) $d['id_tipo_empleado'],
        ], 'id_empleado = ?', [$id]);
    }

    public static function cambiarEstado(int $id, bool $activo): void
    {
        Database::transaction(function () use ($id, $activo) {
            Database::update('empleado', ['activo' => $activo ? 1 : 0], 'id_empleado = ?', [$id]);
            Database::update('usuario', ['activo' => $activo ? 1 : 0], 'id_empleado = ?', [$id]);
        });
    }

    public static function existe(string $campo, string $valor, ?int $excluir = null): bool
    {
        if (!in_array($campo, ['documento', 'correo'], true)) { return false; }
        return (bool) Database::val(
            "SELECT 1 FROM empleado WHERE $campo = ?" . ($excluir ? ' AND id_empleado <> ?' : ''),
            $excluir ? [$valor, $excluir] : [$valor]
        );
    }
}
