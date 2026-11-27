<?php
declare(strict_types=1);

namespace App\Core;

/** Registro de acciones relevantes con usuario, entidad y fecha. */
final class Auditoria
{
    public static function log(string $accion, string $entidad, ?int $idEntidad = null, ?string $detalle = null): void
    {
        try {
            Database::insert('auditoria', [
                'id_usuario' => $_SESSION['uid'] ?? null,
                'accion'     => $accion,
                'entidad'    => $entidad,
                'id_entidad' => $idEntidad,
                'detalle'    => $detalle === null ? null : mb_substr($detalle, 0, 300),
                'ip'         => $_SERVER['REMOTE_ADDR'] ?? null,
                'fecha'      => Database::now(),
            ]);
        } catch (\Throwable) {
            // La auditoría nunca debe impedir la operación principal.
        }
    }
}
