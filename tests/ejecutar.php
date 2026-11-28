<?php
declare(strict_types=1);

/**
 * Ejecuta toda la batería: prepara una base de datos de pruebas con datos
 * sintéticos, levanta el servidor PHP, corre las pruebas unitarias, de
 * sistema, de integración y de seguridad, y deja el informe en JSON.
 * Uso:  php tests/ejecutar.php
 */
$raiz = dirname(__DIR__);
$tmp = sys_get_temp_dir() . '/green_pruebas';
@mkdir("$tmp/sesiones", 0775, true);
foreach (glob("$tmp/sesiones/*") ?: [] as $f) { unlink($f); }
$dbPath = "$tmp/pruebas.sqlite";
putenv("DB_DRIVER=sqlite"); putenv("DB_SQLITE=$dbPath"); putenv('APP_DEBUG=0'); putenv("PRUEBAS_SESIONES=$tmp/sesiones");
putenv('PRUEBAS_BASE=http://127.0.0.1:8090');

echo "== Preparación ==\n";
passthru('cd ' . escapeshellarg($raiz) . ' && php database/instalar.php && php database/semilla.php | head -1', $rc);
if ($rc !== 0) { exit(2); }
$php = PHP_BINARY;
if (@fsockopen('127.0.0.1', 8090, $en, $es, 0.3)) { fwrite(STDERR, "El puerto 8090 ya está ocupado (¿quedó un servidor de una ejecución anterior?). Ciérrelo y repita.\n"); exit(2); }
// «exec» hace que el servidor sea el proceso hijo directo y se pueda cerrar al terminar (no en Windows).
$cmd = sprintf((PHP_OS_FAMILY === 'Windows' ? '' : 'exec ') . '%s -d session.save_path=%s -S 127.0.0.1:8090 -t %s %s', escapeshellarg($php), escapeshellarg("$tmp/sesiones"), escapeshellarg("$raiz/public"), escapeshellarg("$raiz/public/index.php"));
$proc = proc_open($cmd, [1 => ['file', "$tmp/servidor.log", 'w'], 2 => ['file', "$tmp/servidor.log", 'a']], $pipes, $raiz, null);
register_shutdown_function(function () use ($proc) { if (is_resource($proc)) { proc_terminate($proc); proc_close($proc); } });
for ($i = 0; $i < 50; $i++) { if (@file_get_contents('http://127.0.0.1:8090/salud')) { break; } usleep(100000); }
if (!@file_get_contents('http://127.0.0.1:8090/salud')) { fwrite(STDERR, "El servidor no arrancó\n"); exit(2); }

require __DIR__ . '/Marco.php';
require $raiz . '/app/bootstrap.php';
$inicio = microtime(true);
echo "\nPruebas unitarias\n";
require __DIR__ . '/unitarias.php';
require __DIR__ . '/http.php';

$casos = Marco::$casos;
$total = count($casos); $ok = count(array_filter($casos, fn ($c) => $c['estado'] === 'Conforme'));
$porTipo = [];
foreach ($casos as $c) { $porTipo[$c['tipo']]['total'] = ($porTipo[$c['tipo']]['total'] ?? 0) + 1; $porTipo[$c['tipo']]['ok'] = ($porTipo[$c['tipo']]['ok'] ?? 0) + ($c['estado'] === 'Conforme' ? 1 : 0); }
$reqs = [];
foreach ($casos as $c) { foreach ($c['requisitos'] as $r) { $reqs[$r][] = ['caso' => $c['id'], 'estado' => $c['estado']]; } }
ksort($reqs);
$informe = ['fecha' => date('c'), 'php' => PHP_VERSION, 'sqlite' => (new PDO('sqlite::memory:'))->query('select sqlite_version()')->fetchColumn(), 'entorno' => 'Servidor embebido de PHP, SQLite, datos sintéticos',
    'duracion_s' => round(microtime(true) - $inicio, 1), 'total' => $total, 'conformes' => $ok, 'no_conformes' => $total - $ok, 'por_tipo' => $porTipo, 'casos' => $casos, 'requisitos' => $reqs];
@mkdir(__DIR__ . '/resultados', 0775, true);
file_put_contents(__DIR__ . '/resultados/ultima_ejecucion.json', json_encode($informe, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
printf("\n== Resumen ==\n%d casos: %d conformes, %d no conformes (%.1f s)\n", $total, $ok, $total - $ok, $informe['duracion_s']);
foreach ($porTipo as $t => $x) { printf("  %-12s %d/%d\n", $t, $x['ok'], $x['total']); }
exit($ok === $total ? 0 : 1);
