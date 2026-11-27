<?php
declare(strict_types=1);

/**
 * Medición del indicador «solicitudes con información incompleta» (Tabla 42):
 * se envían 300 solicitudes sintéticas —150 completas y 150 con uno a tres datos
 * obligatorios ausentes o inválidos— por el portal y por el registro de la
 * administración, y se cuenta cuántas acepta el sistema. Mide también el tiempo
 * de la tarea «conocer el estado de una solicitud» como cota inferior del sistema.
 * Uso:  php tests/medicion_solicitudes.php
 */
$raiz = dirname(__DIR__);
$tmp = sys_get_temp_dir() . '/green_medicion';
@mkdir("$tmp/sesiones", 0775, true);
foreach (glob("$tmp/sesiones/*") ?: [] as $f) { unlink($f); }
putenv('DB_DRIVER=sqlite'); putenv("DB_SQLITE=$tmp/med.sqlite"); putenv('APP_DEBUG=0');
passthru('cd ' . escapeshellarg($raiz) . ' && php database/instalar.php >/dev/null && php database/semilla.php >/dev/null');
$cmd = sprintf('%s -d session.save_path=%s -S 127.0.0.1:8092 -t %s %s', escapeshellarg(PHP_BINARY), escapeshellarg("$tmp/sesiones"), escapeshellarg("$raiz/public"), escapeshellarg("$raiz/public/index.php"));
$proc = proc_open($cmd, [1 => ['file', "$tmp/s.log", 'w'], 2 => ['file', "$tmp/s.log", 'a']], $p, $raiz, null);
register_shutdown_function(function () use ($proc) { if (is_resource($proc)) { proc_terminate($proc); proc_close($proc); } });
for ($i = 0; $i < 50; $i++) { if (@file_get_contents('http://127.0.0.1:8092/salud')) { break; } usleep(100000); }
require __DIR__ . '/Marco.php';
$base = 'http://127.0.0.1:8092';
$db = new PDO('sqlite:' . "$tmp/med.sqlite"); $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
mt_srand(2026);

$adm = new Navegador($base); $adm->entrar('admin@demo.green.test', 'Demo2026*');
$cli = new Navegador($base); $cli->entrar('elena.vargas@demo.test', 'Demo2026*');
$idC = (int) $db->query("SELECT id_cliente FROM usuario WHERE correo='elena.vargas@demo.test'")->fetchColumn();
$idU = (int) $db->query("SELECT id_ubicacion FROM ubicacion WHERE id_cliente=$idC")->fetchColumn();
$completa = fn () => ['id_cliente' => $idC, 'id_ubicacion' => $idU, 'servicios' => [1], 'fecha_preferida' => date('Y-m-d', strtotime('+' . mt_rand(0, 60) . ' days')),
    'franja' => ['manana', 'tarde', 'cualquiera'][mt_rand(0, 2)], 'contacto_nombre' => 'Contacto ' . mt_rand(1, 999), 'contacto_telefono' => '3' . mt_rand(100000000, 999999999), 'descripcion' => '', 'canal' => 'telefono'];
$danos = [ // campo => variantes de dato ausente o inválido
    'id_ubicacion' => [''], 'servicios' => [[]], 'fecha_preferida' => ['', '   ', '2020-01-01', '31/12/2026', 'pronto'], 'franja' => ['', 'noche'],
    'contacto_nombre' => ['', '   '], 'contacto_telefono' => ['', '123', 'abcdefghij', '   '],
];
$antes = (int) $db->query('SELECT COUNT(*) FROM solicitud')->fetchColumn();
$res = ['completas_enviadas' => 0, 'completas_aceptadas' => 0, 'incompletas_enviadas' => 0, 'incompletas_aceptadas' => 0];
$porCampo = array_fill_keys(array_keys($danos), ['enviadas' => 0, 'aceptadas' => 0]);
for ($i = 0; $i < 300; $i++) {
    $actor = $i % 2 === 0 ? $adm : $cli; $d = $completa();
    $incompleta = $i >= 150; // las primeras 150 son completas y las 150 siguientes llevan datos dañados
    $campos = [];
    if ($incompleta) {
        $k = mt_rand(1, 3); $campos = (array) array_rand($danos, $k);
        foreach ($campos as $c) { $d[$c] = $danos[$c][array_rand($danos[$c])]; }
    }
    $r = $actor->post('/solicitudes', $d);
    $aceptada = $r['codigo'] === 302 && preg_match('#/solicitudes/\d+$#', (string) $r['ubicacion']) === 1;
    if ($incompleta) { $res['incompletas_enviadas']++; $res['incompletas_aceptadas'] += $aceptada ? 1 : 0; foreach ($campos as $c) { $porCampo[$c]['enviadas']++; $porCampo[$c]['aceptadas'] += $aceptada ? 1 : 0; } }
    else { $res['completas_enviadas']++; $res['completas_aceptadas'] += $aceptada ? 1 : 0; }
}
$guardadas = (int) $db->query('SELECT COUNT(*) FROM solicitud')->fetchColumn() - $antes;
$vacias = (int) $db->query("SELECT COUNT(*) FROM solicitud WHERE id_solicitud > (SELECT MAX(id_solicitud)-$guardadas FROM solicitud) AND (TRIM(contacto_nombre)='' OR TRIM(contacto_telefono)='' OR fecha_preferida IS NULL OR TRIM(fecha_preferida)='' OR id_ubicacion IS NULL OR NOT EXISTS (SELECT 1 FROM solicitud_item i WHERE i.id_solicitud=solicitud.id_solicitud))")->fetchColumn();
$res += ['solicitudes_guardadas' => $guardadas, 'guardadas_con_campos_vacios' => $vacias, 'proporcion_incompletas_en_base_pct' => $guardadas ? round(100 * $vacias / $guardadas, 1) : 0.0,
    'rechazo_de_incompletas_pct' => round(100 * ($res['incompletas_enviadas'] - $res['incompletas_aceptadas']) / max(1, $res['incompletas_enviadas']), 1), 'aceptacion_de_completas_pct' => round(100 * $res['completas_aceptadas'] / max(1, $res['completas_enviadas']), 1), 'por_campo' => $porCampo];

// Tarea cronometrada «conocer el estado de una solicitud» (cliente): login → listado → detalle
$t = [];
for ($i = 0; $i < 30; $i++) {
    $n = new Navegador($base); $t0 = hrtime(true);
    $n->entrar('elena.vargas@demo.test', 'Demo2026*'); $l = $n->get('/solicitudes'); preg_match('#href="/solicitudes/(\d+)"#', $l['cuerpo'], $m); $d = $n->get('/solicitudes/' . $m[1]);
    $ok = str_contains($d['cuerpo'], 'badge') && $d['codigo'] === 200; $t[] = (hrtime(true) - $t0) / 1e6; if (!$ok) { throw new RuntimeException('tarea fallida'); }
}
sort($t); $res['tarea_estado'] = ['repeticiones' => 30, 'mediana_ms' => round($t[14], 1), 'p95_ms' => round($t[28], 1), 'peticiones' => 3, 'nota' => 'Tiempo de respuesta del sistema para la tarea; no incluye el tiempo de lectura ni de navegación de una persona.'];
$res['fecha'] = date('c');
file_put_contents(__DIR__ . '/resultados/medicion_solicitudes.json', json_encode($res, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
echo json_encode(array_diff_key($res, ['por_campo' => 1]), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";
foreach ($porCampo as $c => $x) { printf("  %-18s enviadas con ese campo dañado: %3d, aceptadas: %d\n", $c, $x['enviadas'], $x['aceptadas']); }
