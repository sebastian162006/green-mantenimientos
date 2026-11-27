<?php
declare(strict_types=1);

namespace App\Domain;

/** Reglas de autorización a nivel de registro (qué solicitudes ve cada rol). */
final class Politica
{
    public static function puedeVerSolicitud(array $usuario, array $solicitud): bool
    {
        return match ($usuario['rol']) {
            'administrador' => true,
            'tecnico'       => (int) $solicitud['id_tecnico'] === (int) $usuario['id_empleado'],
            'cliente'       => (int) $solicitud['id_cliente'] === (int) $usuario['id_cliente'],
            default         => false,
        };
    }
}
