<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\{Auditoria, Database};
use App\Domain\EstadoSolicitud;

final class Solicitud
{
    public const POR_PAGINA = 15;

    private const SELECT = "SELECT s.*, es.nombre AS estado, es.es_final,
            c.nombres AS cli_nombres, c.apellidos AS cli_apellidos, c.documento AS cli_documento, c.telefono AS cli_telefono,
            u.alias AS sede, u.direccion, u.referencia, m.nombre AS municipio,
            t.nombres AS tec_nombres, t.apellidos AS tec_apellidos
        FROM solicitud s
        JOIN estado_solicitud es ON es.id_estado = s.id_estado
        JOIN cliente c ON c.id_cliente = s.id_cliente
        JOIN ubicacion u ON u.id_ubicacion = s.id_ubicacion
        JOIN municipio m ON m.id_municipio = u.id_municipio
        LEFT JOIN empleado t ON t.id_empleado = s.id_tecnico";

    /** Condiciones comunes de alcance según el rol del usuario. */
    private static function alcance(array $usuario, array &$where, array &$p): void
    {
        if ($usuario['rol'] === 'tecnico') {
            $where[] = 's.id_tecnico = ?';
            $p[] = (int) $usuario['id_empleado'];
        } elseif ($usuario['rol'] === 'cliente') {
            $where[] = 's.id_cliente = ?';
            $p[] = (int) $usuario['id_cliente'];
        }
    }

    public static function buscar(array $f, array $usuario, int $pagina): array
    {
        $where = ['1=1'];
        $p = [];
        self::alcance($usuario, $where, $p);
        if (($f['estado'] ?? '') !== '') { $where[] = 's.id_estado = ?'; $p[] = (int) $f['estado']; }
        if (($f['desde'] ?? '') !== '') { $where[] = 's.fecha_preferida >= ?'; $p[] = $f['desde']; }
        if (($f['hasta'] ?? '') !== '') { $where[] = 's.fecha_preferida <= ?'; $p[] = $f['hasta']; }
        if (($f['tecnico'] ?? '') !== '' && $usuario['rol'] === 'administrador') { $where[] = 's.id_tecnico = ?'; $p[] = (int) $f['tecnico']; }
        if (($f['q'] ?? '') !== '') {
            $where[] = '(s.numero LIKE ? OR c.nombres LIKE ? OR c.apellidos LIKE ? OR u.direccion LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($p, $like, $like, $like, $like);
        }
        $w = implode(' AND ', $where);
        $total = (int) Database::val(
            "SELECT COUNT(*) FROM solicitud s JOIN cliente c ON c.id_cliente = s.id_cliente
             JOIN ubicacion u ON u.id_ubicacion = s.id_ubicacion WHERE $w",
            $p
        );
        $off = max(0, ($pagina - 1) * self::POR_PAGINA);
        $filas = Database::all(self::SELECT . " WHERE $w ORDER BY s.id_solicitud DESC LIMIT " . self::POR_PAGINA . " OFFSET $off", $p);
        $servicios = self::serviciosDe(array_column($filas, 'id_solicitud'));
        foreach ($filas as &$fila) {
            $fila['servicios'] = $servicios[$fila['id_solicitud']] ?? [];
        }
        return ['filas' => $filas, 'total' => $total, 'paginas' => max(1, (int) ceil($total / self::POR_PAGINA))];
    }

    /**
     * Servicios por atender (asignados o en ejecución) ordenados por fecha programada,
     * dentro del alcance del usuario. Incluye los atrasados para que no se pierdan de vista.
     */
    public static function proximos(array $usuario, int $limite = 5): array
    {
        $where = ["es.nombre IN ('Asignada', 'En ejecución')", 's.fecha_programada IS NOT NULL'];
        $p = [];
        self::alcance($usuario, $where, $p);
        $filas = Database::all(
            self::SELECT . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY s.fecha_programada ASC, s.id_solicitud ASC LIMIT ' . max(1, $limite),
            $p
        );
        $servicios = self::serviciosDe(array_column($filas, 'id_solicitud'));
        foreach ($filas as &$f) { $f['servicios'] = $servicios[$f['id_solicitud']] ?? []; }
        return $filas;
    }

    /** @return array<int, string[]> nombres de servicio por solicitud */
    private static function serviciosDe(array $ids): array
    {
        if (!$ids) { return []; }
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $r = [];
        foreach (Database::all(
            "SELECT i.id_solicitud, t.nombre FROM solicitud_item i JOIN tipo_servicio t ON t.id_tipo_servicio = i.id_tipo_servicio
             WHERE i.id_solicitud IN ($marcas) ORDER BY i.id_item",
            array_map('intval', $ids)
        ) as $row) {
            $r[$row['id_solicitud']][] = $row['nombre'];
        }
        return $r;
    }

    public static function encontrar(int $id): ?array
    {
        $s = Database::one(self::SELECT . ' WHERE s.id_solicitud = ?', [$id]);
        if (!$s) { return null; }
        $s['items'] = self::items($id);
        return $s;
    }

    public static function items(int $id): array
    {
        return Database::all(
            'SELECT i.*, t.nombre AS servicio, t.unidad_sugerida, ts.nombre AS sistema_tipo, si.cantidad AS sistema_cantidad, si.capacidad_m3, si.capacidad_unidad
             FROM solicitud_item i
             JOIN tipo_servicio t ON t.id_tipo_servicio = i.id_tipo_servicio
             LEFT JOIN sistema si ON si.id_sistema = i.id_sistema
             LEFT JOIN tipo_sistema ts ON ts.id_tipo_sistema = si.id_tipo_sistema
             WHERE i.id_solicitud = ? ORDER BY i.id_item',
            [$id]
        );
    }

    public static function historial(int $id): array
    {
        return Database::all(
            'SELECT h.*, ea.nombre AS estado_anterior, en.nombre AS estado_nuevo, u.correo AS usuario, r.nombre AS rol
             FROM historial_estado h
             LEFT JOIN estado_solicitud ea ON ea.id_estado = h.id_estado_anterior
             JOIN estado_solicitud en ON en.id_estado = h.id_estado_nuevo
             JOIN usuario u ON u.id_usuario = h.id_usuario
             JOIN rol r ON r.id_rol = u.id_rol
             WHERE h.id_solicitud = ? ORDER BY h.id_historial',
            [$id]
        );
    }

    /** Siguiente número consecutivo del año, p. ej. S-2026-00042. */
    private static function siguienteNumero(): string
    {
        $anio = date('Y');
        $ultimo = Database::val('SELECT MAX(numero) FROM solicitud WHERE numero LIKE ?', ["S-$anio-%"]);
        $n = $ultimo ? ((int) substr((string) $ultimo, -5)) + 1 : 1;
        return sprintf('S-%s-%05d', $anio, $n);
    }

    /**
     * @param array $items lista de ['id_tipo_servicio'=>int,'id_sistema'=>?int,'nota'=>string]
     */
    public static function crear(array $d, array $items, int $idUsuario): int
    {
        return Database::transaction(function () use ($d, $items, $idUsuario) {
            $ahora = Database::now();
            $id = Database::insert('solicitud', [
                'numero'            => self::siguienteNumero(),
                'id_cliente'        => (int) $d['id_cliente'],
                'id_ubicacion'      => (int) $d['id_ubicacion'],
                'id_estado'         => Catalogo::idEstado(EstadoSolicitud::REGISTRADA),
                'canal'             => $d['canal'],
                'fecha_preferida'   => $d['fecha_preferida'],
                'franja'            => $d['franja'],
                'contacto_nombre'   => $d['contacto_nombre'],
                'contacto_telefono' => preg_replace('/[\s\-().]/', '', $d['contacto_telefono']),
                'descripcion'       => ($d['descripcion'] ?? '') !== '' ? $d['descripcion'] : null,
                'creado_por'        => $idUsuario,
                'creado_en'         => $ahora,
                'actualizado_en'    => $ahora,
            ]);
            foreach ($items as $it) {
                Database::insert('solicitud_item', [
                    'id_solicitud'     => $id,
                    'id_tipo_servicio' => (int) $it['id_tipo_servicio'],
                    'id_sistema'       => !empty($it['id_sistema']) ? (int) $it['id_sistema'] : null,
                    'nota'             => ($it['nota'] ?? '') !== '' ? $it['nota'] : null,
                ]);
            }
            Database::insert('historial_estado', [
                'id_solicitud'       => $id,
                'id_estado_anterior' => null,
                'id_estado_nuevo'    => Catalogo::idEstado(EstadoSolicitud::REGISTRADA),
                'id_usuario'         => $idUsuario,
                'observacion'        => 'Solicitud registrada por el canal ' . $d['canal'] . '.',
                'fecha'              => $ahora,
            ]);
            Auditoria::log('crear', 'solicitud', $id);
            return $id;
        });
    }

    /**
     * Cambia el estado aplicando la máquina de estados. Lanza \DomainException
     * si la transición no existe o el rol no puede ejecutarla.
     */
    public static function cambiarEstado(int $id, string $nuevo, array $usuario, ?string $obs = null, array $extra = []): void
    {
        Database::transaction(function () use ($id, $nuevo, $usuario, $obs, $extra) {
            $actual = Database::one(
                'SELECT s.id_estado, es.nombre AS estado FROM solicitud s JOIN estado_solicitud es ON es.id_estado = s.id_estado WHERE s.id_solicitud = ?',
                [$id]
            );
            if (!$actual) { throw new \DomainException('La solicitud no existe.'); }
            if (!EstadoSolicitud::permitida($actual['estado'], $nuevo, $usuario['rol'])) {
                throw new \DomainException("No se puede pasar de «{$actual['estado']}» a «{$nuevo}» con el rol {$usuario['rol']}.");
            }
            $idNuevo = Catalogo::idEstado($nuevo);
            $ahora = Database::now();
            Database::update('solicitud', ['id_estado' => $idNuevo, 'actualizado_en' => $ahora] + $extra, 'id_solicitud = ?', [$id]);
            Database::insert('historial_estado', [
                'id_solicitud'       => $id,
                'id_estado_anterior' => (int) $actual['id_estado'],
                'id_estado_nuevo'    => $idNuevo,
                'id_usuario'         => (int) $usuario['id_usuario'],
                'observacion'        => $obs !== null && $obs !== '' ? mb_substr($obs, 0, 300) : null,
                'fecha'              => $ahora,
            ]);
            Auditoria::log('cambiar_estado', 'solicitud', $id, $actual['estado'] . ' → ' . $nuevo);
        });
    }

    /** Asigna (o reasigna) el técnico y la fecha programada. */
    public static function asignar(int $id, int $idTecnico, string $fechaProgramada, array $usuario, ?string $obs = null): void
    {
        Database::transaction(function () use ($id, $idTecnico, $fechaProgramada, $usuario, $obs) {
            $s = Database::one('SELECT s.id_estado, es.nombre AS estado FROM solicitud s JOIN estado_solicitud es ON es.id_estado = s.id_estado WHERE s.id_solicitud = ?', [$id]);
            $t = Database::one("SELECT e.* FROM empleado e JOIN tipo_empleado te ON te.id_tipo_empleado = e.id_tipo_empleado WHERE e.id_empleado = ? AND e.activo = 1 AND te.nombre = 'Técnico'", [$idTecnico]);
            if (!$s) { throw new \DomainException('La solicitud no existe.'); }
            if (!$t) { throw new \DomainException('El técnico seleccionado no existe o está inactivo.'); }
            $nombreTec = $t['nombres'] . ' ' . $t['apellidos'];
            if ($s['estado'] === EstadoSolicitud::REGISTRADA) {
                self::cambiarEstado($id, EstadoSolicitud::ASIGNADA, $usuario, "Asignada a $nombreTec para el " . date("d/m/Y", strtotime($fechaProgramada)) . "." . ($obs ? " $obs" : ''), [
                    'id_tecnico' => $idTecnico, 'fecha_programada' => $fechaProgramada,
                ]);
            } elseif ($s['estado'] === EstadoSolicitud::ASIGNADA) {
                Database::update('solicitud', ['id_tecnico' => $idTecnico, 'fecha_programada' => $fechaProgramada, 'actualizado_en' => Database::now()], 'id_solicitud = ?', [$id]);
                Database::insert('historial_estado', [
                    'id_solicitud' => $id, 'id_estado_anterior' => (int) $s['id_estado'], 'id_estado_nuevo' => (int) $s['id_estado'],
                    'id_usuario' => (int) $usuario['id_usuario'], 'observacion' => "Reasignada a $nombreTec para el " . date("d/m/Y", strtotime($fechaProgramada)) . "." . ($obs ? " $obs" : ''),
                    'fecha' => Database::now(),
                ]);
                Auditoria::log('reasignar', 'solicitud', $id, $nombreTec);
            } else {
                throw new \DomainException("Una solicitud en estado «{$s['estado']}» no admite asignación.");
            }
        });
    }

    /** Conteo por estado dentro del alcance del usuario (tablero). */
    public static function conteoPorEstado(array $usuario): array
    {
        $where = ['1=1'];
        $p = [];
        self::alcance($usuario, $where, $p);
        $filas = Database::all(
            'SELECT es.nombre, COUNT(s.id_solicitud) AS n FROM estado_solicitud es
             LEFT JOIN solicitud s ON s.id_estado = es.id_estado AND ' . implode(' AND ', $where) . ' GROUP BY es.id_estado, es.nombre, es.orden ORDER BY es.orden',
            $p
        );
        $r = [];
        foreach ($filas as $f) { $r[$f['nombre']] = (int) $f['n']; }
        return $r;
    }

    /** Historial de servicios de un cliente (consulta EQ-10). */
    public static function historialDeCliente(int $idCliente): array
    {
        $filas = Database::all(self::SELECT . ' WHERE s.id_cliente = ? ORDER BY s.fecha_preferida DESC, s.id_solicitud DESC', [$idCliente]);
        $servicios = self::serviciosDe(array_column($filas, 'id_solicitud'));
        foreach ($filas as &$f) { $f['servicios'] = $servicios[$f['id_solicitud']] ?? []; }
        return $filas;
    }

    public static function ultimoServicioFinalizado(int $idCliente): ?string
    {
        return Database::val(
            "SELECT MAX(r.fecha_ejecucion) FROM reporte_servicio r JOIN solicitud s ON s.id_solicitud = r.id_solicitud WHERE s.id_cliente = ?",
            [$idCliente]
        );
    }
}
