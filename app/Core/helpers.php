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

/**
 * Capacidad de un sistema tal como la registró el cliente: en m³ o, si es pequeño, en litros.
 * $m3 viene siempre en m³ (4.5 → «4,5 m³»); con unidad «L» se muestra en litros (0.15 → «150 L»).
 */
function capacidad_texto(mixed $m3, ?string $unidad = 'm3'): string
{
    if ($m3 === null || $m3 === '') { return ''; }
    if ($unidad === 'L') { return number_format((int) round((float) $m3 * 1000), 0, ',', '.') . ' L'; }
    return num_es($m3) . ' m³';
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

/** Ruta de un archivo público con marca de versión para que el navegador no use una copia vieja. */
function asset(string $ruta): string
{
    $archivo = __DIR__ . '/../../public/assets/' . ltrim($ruta, '/');
    $v = is_file($archivo) ? filemtime($archivo) : 0;
    return '/assets/' . ltrim($ruta, '/') . ($v ? '?v=' . $v : '');
}

/** Selector de apariencia (claro / oscuro). Solo se muestra cuando hay JavaScript; la elección la guarda tema.js. */
function selector_tema(): string
{
    $sol = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>';
    $luna = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>';
    return '<div class="tema-sel" role="group" aria-label="Apariencia">'
        . '<button type="button" data-set-tema="claro" aria-pressed="true" title="Modo claro">' . $sol . 'Claro</button>'
        . '<button type="button" data-set-tema="oscuro" aria-pressed="false" title="Modo oscuro">' . $luna . 'Oscuro</button></div>';
}

/** Saludo según la hora del día. */
function saludo(?int $hora = null): string
{
    $hora ??= (int) date('G');
    return $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');
}

/** «viernes 27 de noviembre de 2026». */
function fecha_larga_es(?string $fecha = null): string
{
    $t = $fecha ? strtotime($fecha) : time();
    $dias = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
    $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    return $dias[(int) date('w', $t)] . ' ' . date('j', $t) . ' de ' . $meses[(int) date('n', $t) - 1] . ' de ' . date('Y', $t);
}

/** Iniciales (máximo dos) para el círculo del usuario. */
function iniciales(array $r): string
{
    $n = mb_substr(trim((string) ($r['nombres'] ?? '')), 0, 1);
    $a = mb_substr(trim((string) ($r['apellidos'] ?? '')), 0, 1);
    $i = mb_strtoupper($n . $a);
    return $i !== '' ? $i : mb_strtoupper(mb_substr((string) ($r['correo'] ?? '?'), 0, 1));
}

/** Solo los dígitos de un teléfono. */
function tel_digitos(?string $tel): string
{
    return preg_replace('/\D+/', '', (string) $tel) ?? '';
}

/** Enlace para llamar; vacío si el teléfono no tiene dígitos suficientes. Los de 10 dígitos reciben el indicativo +57. */
function tel_url(?string $tel): string
{
    $d = tel_digitos($tel);
    if (strlen($d) < 7) { return ''; }
    if (strlen($d) === 10) { return 'tel:+57' . $d; }
    return 'tel:' . (strlen($d) >= 11 ? '+' : '') . $d;
}

/** Enlace de WhatsApp (números colombianos de 10 dígitos reciben el prefijo 57). */
function whatsapp_url(?string $tel, string $mensaje = ''): string
{
    $d = tel_digitos($tel);
    if (strlen($d) === 10 && $d[0] === '3') { $d = '57' . $d; }
    if (strlen($d) < 11) { return ''; }
    return 'https://wa.me/' . $d . ($mensaje !== '' ? '?text=' . rawurlencode($mensaje) : '');
}

/** Enlace para abrir la dirección en Google Maps. */
function mapa_url(string $direccion, string $municipio = ''): string
{
    $q = trim($direccion . ($municipio !== '' ? ', ' . $municipio : '') . ', Antioquia, Colombia');
    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($q);
}

/** «Hoy», «Mañana», «En 3 días» o «Atrasado» según la fecha programada. */
function relativo_dias(?string $fecha, ?string $hoy = null): array
{
    if (!$fecha) { return ['', '']; }
    $d = (int) round((strtotime($fecha) - strtotime($hoy ?? date('Y-m-d'))) / 86400);
    return match (true) {
        $d < 0 => ['Atrasado ' . abs($d) . ($d === -1 ? ' día' : ' días'), 'tarde'],
        $d === 0 => ['Hoy', 'hoy'],
        $d === 1 => ['Mañana', 'pronto'],
        default => ['En ' . $d . ' días', ''],
    };
}
