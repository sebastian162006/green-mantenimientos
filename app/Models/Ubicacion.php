<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Sedes (ubicaciones) de un cliente y los sistemas que se atienden en cada una. */
final class Ubicacion
{
    public static function deCliente(int $idCliente): array
    {
        $u = Database::all(
            'SELECT u.*, m.nombre AS municipio FROM ubicacion u JOIN municipio m ON m.id_municipio = u.id_municipio
             WHERE u.id_cliente = ? AND u.activo = 1 ORDER BY u.alias',
            [$idCliente]
        );
        foreach ($u as &$fila) {
            $fila['sistemas'] = self::sistemas((int) $fila['id_ubicacion']);
        }
        return $u;
    }

    public static function encontrar(int $id): ?array
    {
        return Database::one(
            'SELECT u.*, m.nombre AS municipio FROM ubicacion u JOIN municipio m ON m.id_municipio = u.id_municipio WHERE u.id_ubicacion = ?',
            [$id]
        );
    }

    public static function sistemas(int $idUbicacion): array
    {
        return Database::all(
            'SELECT s.*, t.nombre AS tipo FROM sistema s JOIN tipo_sistema t ON t.id_tipo_sistema = s.id_tipo_sistema
             WHERE s.id_ubicacion = ? AND s.activo = 1 ORDER BY s.id_sistema',
            [$idUbicacion]
        );
    }

    /** Crea la sede y, opcionalmente, su primer sistema en una sola transacción. */
    public static function crear(int $idCliente, array $d, array $sistemas): int
    {
        return Database::transaction(function () use ($idCliente, $d, $sistemas) {
            $id = Database::insert('ubicacion', [
                'id_cliente'        => $idCliente,
                'alias'             => $d['alias'],
                'direccion'         => $d['direccion'],
                'id_municipio'      => (int) $d['id_municipio'],
                'referencia'        => ($d['referencia'] ?? '') !== '' ? $d['referencia'] : null,
                'contacto_nombre'   => $d['contacto_nombre'],
                'contacto_telefono' => preg_replace('/[\s\-().]/', '', $d['contacto_telefono']),
                'activo'            => 1,
                'creado_en'         => Database::now(),
            ]);
            foreach ($sistemas as $s) {
                Database::insert('sistema', [
                    'id_ubicacion'    => $id,
                    'id_tipo_sistema' => (int) $s['id_tipo_sistema'],
                    'cantidad'        => max(1, (int) $s['cantidad']),
                    'capacidad_m3'    => $s['capacidad_m3'] !== '' ? str_replace(',', '.', (string) $s['capacidad_m3']) : null,
                    'capacidad_unidad' => ($s['capacidad_unidad'] ?? 'm3') === 'L' ? 'L' : 'm3',
                    'descripcion'     => ($s['descripcion'] ?? '') !== '' ? $s['descripcion'] : null,
                    'activo'          => 1,
                ]);
            }
            return $id;
        });
    }

    public static function pertenece(int $idUbicacion, int $idCliente): bool
    {
        return (bool) Database::val('SELECT 1 FROM ubicacion WHERE id_ubicacion = ? AND id_cliente = ? AND activo = 1', [$idUbicacion, $idCliente]);
    }
}
