<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\{Auditoria, Database};
use App\Domain\EstadoSolicitud;

/** Reporte del servicio ejecutado: cantidades por servicio y disposición final. */
final class Reporte
{
    public static function deSolicitud(int $idSolicitud): ?array
    {
        $r = Database::one(
            'SELECT r.*, e.nombres AS tec_nombres, e.apellidos AS tec_apellidos FROM reporte_servicio r
             JOIN empleado e ON e.id_empleado = r.id_tecnico WHERE r.id_solicitud = ?',
            [$idSolicitud]
        );
        if (!$r) { return null; }
        $r['cantidades'] = Database::all(
            'SELECT q.*, t.nombre AS servicio FROM reporte_cantidad q JOIN tipo_servicio t ON t.id_tipo_servicio = q.id_tipo_servicio WHERE q.id_reporte = ? ORDER BY q.id_cantidad',
            [$r['id_reporte']]
        );
        $r['disposiciones'] = Database::all('SELECT * FROM disposicion_final WHERE id_reporte = ? ORDER BY id_disposicion', [$r['id_reporte']]);
        return $r;
    }

    /**
     * Registra el reporte y finaliza la solicitud en una sola transacción:
     * si algo falla, la solicitud sigue «En ejecución» y no queda reporte parcial.
     */
    public static function registrar(array $sol, array $usuario, array $d, array $cantidades, array $disposiciones): int
    {
        return Database::transaction(function () use ($sol, $usuario, $d, $cantidades, $disposiciones) {
            $codigo = strtoupper(substr(hash('sha256', $sol['numero'] . '|' . $d['fecha_ejecucion'] . '|' . $d['recibido_por'] . '|' . $d['documento_recibe'] . '|' . microtime(true)), 0, 12));
            $id = Database::insert('reporte_servicio', [
                'id_solicitud'     => (int) $sol['id_solicitud'],
                'id_tecnico'       => (int) $usuario['id_empleado'],
                'fecha_ejecucion'  => $d['fecha_ejecucion'],
                'hora_inicio'      => $d['hora_inicio'],
                'hora_fin'         => $d['hora_fin'],
                'recibido_por'     => $d['recibido_por'],
                'documento_recibe' => $d['documento_recibe'],
                'conductor'        => ($d['conductor'] ?? '') !== '' ? $d['conductor'] : null,
                'placa'            => ($d['placa'] ?? '') !== '' ? strtoupper($d['placa']) : null,
                'observaciones'    => ($d['observaciones'] ?? '') !== '' ? $d['observaciones'] : null,
                'codigo_verificacion' => $codigo,
                'creado_en'        => Database::now(),
            ]);
            foreach ($cantidades as $q) {
                Database::insert('reporte_cantidad', [
                    'id_reporte' => $id,
                    'id_tipo_servicio' => (int) $q['id_tipo_servicio'],
                    'cantidad' => str_replace(',', '.', (string) $q['cantidad']),
                    'unidad' => $q['unidad'],
                    'detalle' => ($q['detalle'] ?? '') !== '' ? $q['detalle'] : null,
                ]);
            }
            foreach ($disposiciones as $x) {
                Database::insert('disposicion_final', [
                    'id_reporte' => $id,
                    'sitio' => $x['sitio'],
                    'numero_control' => $x['numero_control'],
                    'fecha_hora' => str_replace('T', ' ', $x['fecha_hora']) . (strlen($x['fecha_hora']) === 16 ? ':00' : ''),
                    'tipo_residuo' => $x['tipo_residuo'],
                    'cantidad' => str_replace(',', '.', (string) $x['cantidad']),
                    'unidad' => $x['unidad'],
                    'tiquete_bascula' => ($x['tiquete_bascula'] ?? '') !== '' ? $x['tiquete_bascula'] : null,
                ]);
            }
            Solicitud::cambiarEstado((int) $sol['id_solicitud'], EstadoSolicitud::FINALIZADA, $usuario, 'Servicio ejecutado y reportado. Constancia ' . $codigo . '.');
            Auditoria::log('crear', 'reporte_servicio', $id);
            return $id;
        });
    }
}
