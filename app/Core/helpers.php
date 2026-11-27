<?php
declare(strict_types=1);

use App\Core\Csrf;

/** Escapa un valor para imprimirlo en HTML (protección contra XSS). */
function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = '/'): string
{
    return $path;
}

function csrf_field(): string
{
    return Csrf::field();
}

function old(string $key, mixed $default = ''): string
{
    $v = old_raw($key, $default);
    return e(is_array($v) ? '' : $v);
}

function fecha_es(?string $fecha, bool $conHora = false): string
{
    if (!$fecha) { return '—'; }
    $t = strtotime($fecha);
    $meses = ['ene','feb','mar','abr','may','jun','jul','ago','sep','oct','nov','dic'];
    $s = date('j', $t) . ' ' . $meses[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
    return $conHora ? $s . ', ' . date('H:i', $t) : $s;
}

function estado_clase(string $estado): string
{
    return match ($estado) {
        'Registrada'   => 'st-reg',
        'Asignada'     => 'st-asig',
        'En ejecución' => 'st-ejec',
        'Finalizada'   => 'st-fin',
        'Cancelada'    => 'st-canc',
        default        => 'st-reg',
    };
}

function nombre_completo(array $r): string
{
    return trim(($r['nombres'] ?? '') . ' ' . ($r['apellidos'] ?? ''));
}

/** Errores de validación del formulario anterior (se consumen una sola vez). */
function errores(): array
{
    static $e = null;
    if ($e === null) {
        $e = $_SESSION['_errores'] ?? [];
        unset($_SESSION['_errores']);
    }
    return $e;
}

function err(string $campo): string
{
    $e = errores();
    return isset($e[$campo]) ? '<span class="campo-error" role="alert">' . e($e[$campo]) . '</span>' : '';
}

/** Valor crudo del formulario anterior (puede ser arreglo). */
function old_raw(string $key, mixed $default = null): mixed
{
    static $old = null;
    if ($old === null) {
        $old = $_SESSION['_old_raw'] ?? [];
        unset($_SESSION['_old_raw']);
    }
    return $old[$key] ?? $default;
}

function selected(mixed $actual, mixed $valor): string
{
    return (string) $actual === (string) $valor ? ' selected' : '';
}

function checked(mixed $cond): string
{
    return $cond ? ' checked' : '';
}

function unidad_texto(string $u): string
{
    return ['m3' => 'm³', 'L' => 'L', 'kg' => 'kg', 'und' => 'und'][$u] ?? $u;
}

/** Controles de paginación conservando los filtros de la consulta. */
function paginacion(int $pagina, int $paginas, array $params, string $base): string
{
    if ($paginas <= 1) { return ''; }
    $link = function (int $p, string $txt, bool $activo = false, bool $deshab = false) use ($params, $base): string {
        if ($deshab) { return '<span class="pg pg-off">' . $txt . '</span>'; }
        $q = http_build_query(array_filter($params + ['pagina' => $p], fn ($v) => $v !== '' && $v !== null));
        $q = http_build_query(array_filter(['pagina' => $p] + $params, fn ($v) => $v !== '' && $v !== null));
        return '<a class="pg' . ($activo ? ' pg-on' : '') . '" href="' . e($base . '?' . $q) . '">' . $txt . '</a>';
    };
    $h = '<nav class="pager" aria-label="Paginación">';
    $h .= $link($pagina - 1, '‹ Anterior', false, $pagina <= 1);
    $ini = max(1, $pagina - 2);
    $fin = min($paginas, $pagina + 2);
    for ($i = $ini; $i <= $fin; $i++) { $h .= $link($i, (string) $i, $i === $pagina); }
    $h .= $link($pagina + 1, 'Siguiente ›', false, $pagina >= $paginas);
    return $h . '</nav>';
}

function rol_texto(string $rol): string
{
    return ['administrador' => 'Administración', 'tecnico' => 'Técnico', 'cliente' => 'Cliente'][$rol] ?? $rol;
}

/** Número con coma decimal y sin ceros sobrantes: 4.50 → «4,5»; 10.00 → «10». */
function num_es(mixed $n): string
{
    $t = number_format((float) $n, 2, ',', '.');
    return rtrim(rtrim($t, '0'), ',');
}

function canal_texto(string $canal): string
{
    return ['web' => 'Portal web', 'telefono' => 'Teléfono', 'whatsapp' => 'WhatsApp', 'presencial' => 'Presencial'][$canal] ?? $canal;
}
