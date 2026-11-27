<?php
declare(strict_types=1);

namespace App\Core;

/** Base de los controladores: renderizado, redirecciones y errores. */
class Controller
{
    protected function view(string $tpl, array $data = [], string $layout = 'main'): void
    {
        $data['usuario'] = Auth::user();
        $data['flash'] = Session::pullFlash();
        $file = __DIR__ . '/../Views/' . $tpl . '.php';
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        $content = ob_get_clean();
        if ($layout === '') {
            echo $content;
            return;
        }
        require __DIR__ . '/../Views/layouts/' . $layout . '.php';
    }

    protected function redirect(string $to, ?string $tipo = null, ?string $mensaje = null): never
    {
        if ($tipo !== null && $mensaje !== null) {
            Session::flash($tipo, $mensaje);
        }
        header('Location: ' . $to);
        exit;
    }

    protected function back(string $fallback, array $errores = [], array $old = []): never
    {
        if ($errores) {
            Session::flash('error', 'Revise los datos del formulario: ' . count($errores) . ' campo(s) con problemas.');
            $_SESSION['_errores'] = $errores;
            foreach (['clave', 'clave2', 'clave_actual', '_csrf', 'clave_temporal'] as $secreto) {
                unset($old[$secreto]);
            }
            Session::old($old);
        }
        $this->redirect($fallback);
    }

    public function abortPublic(int $codigo): never
    {
        $this->abort($codigo);
    }

    protected function abort(int $codigo, ?string $mensaje = null): never
    {
        http_response_code($codigo);
        $titulos = [
            403 => 'Acceso denegado',
            404 => 'Página no encontrada',
            405 => 'Método no permitido',
            419 => 'La sesión del formulario expiró',
            500 => 'Error interno',
        ];
        $detalle = $mensaje ?? match ($codigo) {
            403 => 'Su rol no tiene permiso para ver o ejecutar esto.',
            404 => 'El recurso que busca no existe o fue movido.',
            405 => 'La acción solicitada no está disponible por este medio.',
            419 => 'No se pudo verificar el formulario. Vuelva a cargar la página e inténtelo de nuevo.',
            default => 'Ocurrió un problema. Intente de nuevo.',
        };
        // Un visitante sin sesión ve el error con el diseño de acceso; el menú solo se ofrece a quien ya entró.
        $this->view('errors/error', ['codigo' => $codigo, 'titulo' => $titulos[$codigo] ?? 'Error', 'detalle' => $detalle], Auth::user() ? 'main' : 'auth');
        exit;
    }

    protected function input(string $key, string $default = ''): string
    {
        // Solo se aceptan valores escalares: un parámetro enviado como arreglo (?q[]=x) se trata como ausente.
        foreach ([$_POST, $_GET] as $origen) {
            if (isset($origen[$key]) && is_string($origen[$key])) { return trim($origen[$key]); }
        }
        return $default;
    }

    protected function post(): array
    {
        $d = [];
        foreach ($_POST as $k => $v) {
            if (is_string($v)) { $d[$k] = trim($v); } elseif (is_array($v)) { $d[$k] = $v; }
        }
        return $d;
    }

    protected function json(array $data, int $codigo = 200): never
    {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
