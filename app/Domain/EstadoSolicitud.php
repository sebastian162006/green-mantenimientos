<?php
declare(strict_types=1);

namespace App\Domain;

/**
 * Máquina de estados de una solicitud. Es la única fuente de las reglas de
 * transición: los controladores la consultan y nunca cambian el estado por
 * su cuenta.
 */
final class EstadoSolicitud
{
    public const REGISTRADA   = 'Registrada';
    public const ASIGNADA     = 'Asignada';
    public const EN_EJECUCION = 'En ejecución';
    public const FINALIZADA   = 'Finalizada';
    public const CANCELADA    = 'Cancelada';

    /** estado actual => [estado destino => roles que pueden ejecutarla] */
    private const TRANSICIONES = [
        self::REGISTRADA   => [self::ASIGNADA => ['administrador'], self::CANCELADA => ['administrador', 'cliente']],
        self::ASIGNADA     => [self::EN_EJECUCION => ['tecnico'], self::CANCELADA => ['administrador']],
        self::EN_EJECUCION => [self::FINALIZADA => ['tecnico'], self::CANCELADA => ['administrador']],
        self::FINALIZADA   => [],
        self::CANCELADA    => [],
    ];

    public static function todos(): array
    {
        return array_keys(self::TRANSICIONES);
    }

    public static function permitida(string $desde, string $hacia, string $rol): bool
    {
        return in_array($rol, self::TRANSICIONES[$desde][$hacia] ?? [], true);
    }

    public static function destinos(string $desde, string $rol): array
    {
        $r = [];
        foreach (self::TRANSICIONES[$desde] ?? [] as $hacia => $roles) {
            if (in_array($rol, $roles, true)) { $r[] = $hacia; }
        }
        return $r;
    }

    public static function esFinal(string $estado): bool
    {
        return in_array($estado, [self::FINALIZADA, self::CANCELADA], true);
    }
}
