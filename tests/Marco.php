<?php
declare(strict_types=1);

/**
 * Mini marco de pruebas sin dependencias. Cada caso declara su identificador,
 * los requisitos que verifica y el tipo de prueba; el resultado queda en JSON
 * para construir la matriz de cumplimiento del documento sin copiar a mano.
 */
final class Marco
{
    /** @var array<int,array<string,mixed>> */
    public static array $casos = [];
    public static string $tipo = 'funcional';

    /**
     * @param string[] $reqs requisitos que verifica el caso
     */
    public static function caso(string $id, array $reqs, string $descripcion, callable $fn, ?string $tipo = null): void
    {
        $t0 = hrtime(true);
        $estado = 'Conforme';
        $detalle = '';
        try {
            $fn();
        } catch (\Throwable $e) {
            $estado = 'No conforme';
            $detalle = $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';
        }
        $ms = (hrtime(true) - $t0) / 1e6;
        self::$casos[] = ['id' => $id, 'tipo' => $tipo ?? self::$tipo, 'requisitos' => $reqs, 'descripcion' => $descripcion,
            'estado' => $estado, 'detalle' => $detalle, 'ms' => round($ms, 1)];
        printf("  %s %-9s %s%s\n", $estado === 'Conforme' ? '✔' : '✘', $id, $descripcion, $detalle ? "\n      → $detalle" : '');
    }

    public static function verdad(bool $cond, string $msg): void
    {
        if (!$cond) { throw new \RuntimeException($msg); }
    }

    public static function igual(mixed $esperado, mixed $obtenido, string $msg = ''): void
    {
        if ($esperado !== $obtenido) {
            throw new \RuntimeException(($msg ? $msg . ': ' : '') . 'esperado ' . var_export($esperado, true) . ', obtenido ' . var_export($obtenido, true));
        }
    }

    public static function contiene(string $pajar, string $aguja, string $msg = ''): void
    {
        if (!str_contains($pajar, $aguja)) {
            throw new \RuntimeException(($msg ?: 'no contiene') . ': «' . $aguja . '»');
        }
    }

    public static function noContiene(string $pajar, string $aguja, string $msg = ''): void
    {
        if (str_contains($pajar, $aguja)) {
            throw new \RuntimeException(($msg ?: 'contiene lo que no debería') . ': «' . $aguja . '»');
        }
    }
}

/** Cliente HTTP con cookies y extracción de token CSRF. */
final class Navegador
{
    public string $cookie = '';
    public ?array $ultima = null;

    public function __construct(private string $base) {}

    /** @return array{codigo:int,cuerpo:string,cabeceras:string,ubicacion:?string,ms:float} */
    public function pedir(string $metodo, string $ruta, array $datos = [], bool $sinCsrf = false): array
    {
        if ($metodo === 'POST' && !$sinCsrf && !isset($datos['_csrf'])) {
            $datos['_csrf'] = $this->csrf();
        }
        $ch = curl_init($this->base . $ruta);
        $hdr = [];
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 30,
            CURLOPT_CUSTOMREQUEST => $metodo,
        ]);
        if ($metodo === 'POST') { curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($datos)); }
        if ($this->cookie !== '') { curl_setopt($ch, CURLOPT_COOKIE, $this->cookie); }
        $t0 = hrtime(true);
        $r = curl_exec($ch);
        $ms = (hrtime(true) - $t0) / 1e6;
        if ($r === false) { throw new \RuntimeException('Sin respuesta del servidor: ' . curl_error($ch)); }
        $cod = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $n = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $cab = substr($r, 0, $n);
        $cuerpo = substr($r, $n);
        if (preg_match_all('/^Set-Cookie:\s*GREENSESS=([^;]*)/mi', $cab, $m)) { $this->cookie = 'GREENSESS=' . end($m[1]); }
        $ubi = preg_match('/^Location:\s*(\S+)/mi', $cab, $mm) ? $mm[1] : null;
        return $this->ultima = ['codigo' => $cod, 'cuerpo' => $cuerpo, 'cabeceras' => $cab, 'ubicacion' => $ubi, 'ms' => $ms];
    }

    public function get(string $ruta): array { return $this->pedir('GET', $ruta); }
    public function post(string $ruta, array $datos = []): array { return $this->pedir('POST', $ruta, $datos); }

    /** Token CSRF vigente en esta sesión: lo lee de cualquier página que traiga formulario. */
    public function csrf(): string
    {
        foreach (['/', '/login', '/registro'] as $ruta) {
            $ch = curl_init($this->base . $ruta);
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true]);
            if ($this->cookie !== '') { curl_setopt($ch, CURLOPT_COOKIE, $this->cookie); }
            $r = curl_exec($ch);
            if (preg_match_all('/^Set-Cookie:\s*GREENSESS=([^;]*)/mi', $r, $m)) { $this->cookie = 'GREENSESS=' . end($m[1]); }
            if (preg_match('/name="_csrf" value="([^"]+)"/', $r, $mm)) { return $mm[1]; }
        }
        throw new \RuntimeException('No se encontró token CSRF');
    }

    public function entrar(string $correo, string $clave): array
    {
        $this->cookie = '';
        $r = $this->post('/login', ['correo' => $correo, 'clave' => $clave]);
        return $r;
    }

    public function salir(): void { $this->post('/logout'); $this->cookie = ''; }
}
