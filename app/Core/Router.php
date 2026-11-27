<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Enrutador de un solo punto de entrada. Cada ruta declara su método HTTP,
 * su patrón, el controlador y quién puede acceder:
 *   'public'  → cualquiera
 *   'auth'    → cualquier usuario autenticado
 *   [roles]   → solo los roles listados
 */
final class Router
{
    private array $routes = [];

    public function add(string $method, string $pattern, array $handler, string|array $access = 'auth'): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>\d+)', $pattern) . '$#';
        $this->routes[] = compact('method', 'regex', 'handler', 'access');
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
        }
        $permitidoOtroMetodo = false;
        foreach ($this->routes as $r) {
            if (!preg_match($r['regex'], $path, $m)) {
                continue;
            }
            if ($r['method'] !== $method) {
                $permitidoOtroMetodo = true;
                continue;
            }
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            $this->run($r, array_map('intval', $params));
            return;
        }
        $c = new Controller();
        $c->abortPublic($permitidoOtroMetodo ? 405 : 404);
    }

    private function run(array $r, array $params): void
    {
        [$class, $action] = $r['handler'];
        /** @var Controller $controller */
        $controller = new $class();

        if ($r['method'] === 'POST' && !Csrf::valid($_POST['_csrf'] ?? null)) {
            $controller->abortPublic(419);
        }
        if ($r['access'] !== 'public') {
            if (Auth::user() === null) {
                Session::flash('aviso', 'Inicie sesión para continuar.');
                $_SESSION['_destino'] = $_SERVER['REQUEST_URI'] ?? '/';
                header('Location: /login');
                exit;
            }
            if (is_array($r['access']) && !in_array(Auth::user()['rol'], $r['access'], true)) {
                Auditoria::log('acceso_denegado', 'ruta', null, $_SERVER['REQUEST_URI'] ?? '');
                $controller->abortPublic(403);
            }
        }
        $controller->$action(...array_values($params));
    }
}
