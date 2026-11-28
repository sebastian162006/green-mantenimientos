<?php
declare(strict_types=1);

/**
 * Punto de entrada único (front controller). Todo el tráfico pasa por aquí:
 * cabeceras de seguridad, sesión, manejo de errores y enrutamiento.
 */
require __DIR__ . '/../app/bootstrap.php';

use App\Controllers\{AuthController, ClienteController, ConstanciaController, EmpleadoController, HomeController, ServicioController, SolicitudController, UbicacionController};
use App\Core\{Config, Router, Session};

// Servidor embebido de PHP: los archivos estáticos se sirven directamente.
if (PHP_SAPI === 'cli-server') {
    $ruta = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if ($ruta !== '/' && is_file(__DIR__ . $ruta) && !str_ends_with($ruta, '.php')) {
        return false;
    }
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-ancestors 'none'; form-action 'self'");
header('Permissions-Policy: geolocation=(), camera=(), microphone=()');

set_exception_handler(static function (\Throwable $e): void {
    error_log('[green-mantenimientos] ' . get_class($e) . ': ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) { http_response_code(500); }
    if (Config::get('debug')) {
        echo '<pre>' . htmlspecialchars((string) $e) . '</pre>';
        return;
    }
    echo '<!doctype html><meta charset="utf-8"><title>Error</title><p style="font-family:sans-serif;margin:3rem">Ocurrió un problema inesperado. Intente de nuevo; si persiste, avise a la empresa.</p>';
});

Session::start();

$r = new Router();
$todos = ['administrador', 'tecnico', 'cliente'];
$admin = ['administrador'];

// Acceso
$r->add('GET',  '/login',      [AuthController::class, 'loginForm'], 'public');
$r->add('POST', '/login',      [AuthController::class, 'login'], 'public');
$r->add('POST', '/logout',     [AuthController::class, 'logout'], 'auth');
$r->add('GET',  '/registro',   [AuthController::class, 'registroForm'], 'public');
$r->add('POST', '/registro',   [AuthController::class, 'registro'], 'public');
$r->add('GET',  '/recuperar',  [AuthController::class, 'recuperarForm'], 'public');
$r->add('POST', '/recuperar',  [AuthController::class, 'recuperar'], 'public');
$r->add('GET',  '/restablecer', [AuthController::class, 'restablecerForm'], 'public');
$r->add('POST', '/restablecer', [AuthController::class, 'restablecer'], 'public');
$r->add('GET',  '/salud',      [HomeController::class, 'salud'], 'public');
$r->add('GET',  '/',           [HomeController::class, 'index'], 'auth');

// Clientes y ubicaciones (administración)
$r->add('GET',  '/clientes',                       [ClienteController::class, 'index'], $admin);
$r->add('GET',  '/clientes/nuevo',                 [ClienteController::class, 'create'], $admin);
$r->add('POST', '/clientes',                       [ClienteController::class, 'store'], $admin);
$r->add('GET',  '/clientes/{id}',                  [ClienteController::class, 'show'], $admin);
$r->add('GET',  '/clientes/{id}/editar',           [ClienteController::class, 'edit'], $admin);
$r->add('POST', '/clientes/{id}',                  [ClienteController::class, 'update'], $admin);
$r->add('POST', '/clientes/{id}/estado',           [ClienteController::class, 'toggle'], $admin);
$r->add('GET',  '/clientes/{id}/historial',        [ClienteController::class, 'historial'], $admin);
$r->add('GET',  '/clientes/{id}/ubicaciones/nueva', [UbicacionController::class, 'createAdmin'], $admin);
$r->add('POST', '/clientes/{id}/ubicaciones',      [UbicacionController::class, 'storeAdmin'], $admin);

// Autogestión del cliente
$r->add('GET',  '/mis-direcciones',        [UbicacionController::class, 'mine'], ['cliente']);
$r->add('GET',  '/mis-direcciones/nueva',  [UbicacionController::class, 'createMine'], ['cliente']);
$r->add('POST', '/mis-direcciones',        [UbicacionController::class, 'storeMine'], ['cliente']);

// Empleados
$r->add('GET',  '/empleados',              [EmpleadoController::class, 'index'], $admin);
$r->add('GET',  '/empleados/nuevo',        [EmpleadoController::class, 'create'], $admin);
$r->add('POST', '/empleados',              [EmpleadoController::class, 'store'], $admin);
$r->add('GET',  '/empleados/{id}/editar',  [EmpleadoController::class, 'edit'], $admin);
$r->add('POST', '/empleados/{id}',         [EmpleadoController::class, 'update'], $admin);
$r->add('POST', '/empleados/{id}/estado',  [EmpleadoController::class, 'toggle'], $admin);

// Solicitudes
$r->add('GET',  '/solicitudes',                    [SolicitudController::class, 'index'], $todos);
$r->add('GET',  '/solicitudes/nueva',              [SolicitudController::class, 'create'], ['administrador', 'cliente']);
$r->add('POST', '/solicitudes',                    [SolicitudController::class, 'store'], ['administrador', 'cliente']);
$r->add('GET',  '/solicitudes/{id}',               [SolicitudController::class, 'show'], $todos);
$r->add('POST', '/solicitudes/{id}/asignar',       [SolicitudController::class, 'asignar'], $admin);
$r->add('POST', '/solicitudes/{id}/cancelar',      [SolicitudController::class, 'cancelar'], ['administrador', 'cliente']);
$r->add('POST', '/solicitudes/{id}/iniciar',       [ServicioController::class, 'iniciar'], ['tecnico']);
$r->add('GET',  '/solicitudes/{id}/reporte',       [ServicioController::class, 'form'], ['tecnico']);
$r->add('POST', '/solicitudes/{id}/reporte',       [ServicioController::class, 'store'], ['tecnico']);
$r->add('GET',  '/solicitudes/{id}/constancia.pdf', [ConstanciaController::class, 'pdf'], $todos);

$r->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
