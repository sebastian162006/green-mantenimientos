<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Cliente
{
    public const POR_PAGINA = 12;

    public static function buscar(string $q, string $estado, int $pagina): array
    {
        $where = ['1=1'];
        $p = [];
        if ($q !== '') {
            $where[] = '(c.nombres LIKE ? OR c.apellidos LIKE ? OR c.documento LIKE ? OR c.telefono LIKE ? OR c.correo LIKE ?)';
            $like = '%' . $q . '%';
            array_push($p, $like, $like, $like, $like, $like);
        }
        if ($estado === 'activos') { $where[] = 'c.activo = 1'; }
        if ($estado === 'inactivos') { $where[] = 'c.activo = 0'; }
        $w = implode(' AND ', $where);
        $total = (int) Database::val("SELECT COUNT(*) FROM cliente c WHERE $w", $p);
        $off = max(0, ($pagina - 1) * self::POR_PAGINA);
        $filas = Database::all(
            "SELECT c.*, (SELECT COUNT(*) FROM solicitud s WHERE s.id_cliente = c.id_cliente) AS n_solicitudes
             FROM cliente c WHERE $w ORDER BY c.nombres, c.apellidos LIMIT " . self::POR_PAGINA . " OFFSET $off",
            $p
        );
        return ['filas' => $filas, 'total' => $total, 'paginas' => max(1, (int) ceil($total / self::POR_PAGINA))];
    }

    public static function listaActivos(): array
    {
        return Database::all('SELECT id_cliente, nombres, apellidos, documento FROM cliente WHERE activo = 1 ORDER BY nombres, apellidos');
    }

    public static function encontrar(int $id): ?array
    {
        return Database::one('SELECT * FROM cliente WHERE id_cliente = ?', [$id]);
    }

    public static function crear(array $d): int
    {
        $autoriza = !empty($d['autoriza_datos']);
        return Database::insert('cliente', [
            'tipo_cliente'   => $d['tipo_cliente'],
            'tipo_documento' => $d['tipo_documento'],
            'documento'      => $d['documento'],
            'nombres'        => $d['nombres'],
            'apellidos'      => ($d['apellidos'] ?? '') !== '' ? $d['apellidos'] : null,
            'telefono'       => preg_replace('/[\s\-().]/', '', $d['telefono']),
            'correo'         => mb_strtolower($d['correo']),
            'autoriza_datos' => $autoriza ? 1 : 0,
            'fecha_autorizacion' => $autoriza ? Database::now() : null,
            'activo'         => 1,
            'creado_en'      => Database::now(),
        ]);
    }

    public static function actualizar(int $id, array $d): void
    {
        Database::update('cliente', [
            'tipo_cliente'   => $d['tipo_cliente'],
            'tipo_documento' => $d['tipo_documento'],
            'documento'      => $d['documento'],
            'nombres'        => $d['nombres'],
            'apellidos'      => ($d['apellidos'] ?? '') !== '' ? $d['apellidos'] : null,
            'telefono'       => preg_replace('/[\s\-().]/', '', $d['telefono']),
            'correo'         => mb_strtolower($d['correo']),
        ], 'id_cliente = ?', [$id]);
    }

    public static function cambiarEstado(int $id, bool $activo): void
    {
        Database::update('cliente', ['activo' => $activo ? 1 : 0], 'id_cliente = ?', [$id]);
    }

    public static function documentoExiste(string $doc, ?int $excluir = null): bool
    {
        return (bool) Database::val(
            'SELECT 1 FROM cliente WHERE documento = ?' . ($excluir ? ' AND id_cliente <> ?' : ''),
            $excluir ? [$doc, $excluir] : [$doc]
        );
    }

    public static function total(): int
    {
        return (int) Database::val('SELECT COUNT(*) FROM cliente');
    }
}
