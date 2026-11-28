<?php
declare(strict_types=1);

/**
 * Pruebas de rendimiento (RNF-02, RNF-03): carga una base con 1.000 clientes y
 * 5.000 solicitudes sintéticas, mide los tiempos de respuesta de las pantallas
 * principales y repite con 10 usuarios simultáneos.
 * Uso:  php tests/rendimiento.php
 */
$raiz = dirname(__DIR__);
$tmp = sys_get_temp_dir() . '/green_rend';
@mkdir("$tmp/sesiones", 0775, true);
foreach (glob("$tmp/sesiones/*") ?: [] as $f) { unlink($f); }
$dbPath = "$tmp/rend.sqlite";
putenv('DB_DRIVER=sqlite'); putenv("DB_SQLITE=$dbPath"); putenv('APP_DEBUG=0');
passthru('cd ' . escapeshellarg($raiz) . ' && php database/instalar.php >/dev/null && php database/semilla.php >/dev/null', $rc);
require __DIR__ . '/Marco.php';
require $raiz . '/app/bootstrap.php';

// ---- Carga de datos sintéticos
mt_srand(2026);
$pdo = \App\Core\Database::pdo();
$pdo->beginTransaction();
$now = date('Y-m-d H:i:s');
$nombres = ['Ana', 'Luis', 'Marta', 'Carlos', 'Sofía', 'Jorge', 'Paula', 'Andrés', 'Diana', 'Felipe', 'Natalia', 'Camilo'];
$apes = ['Gómez', 'Restrepo', 'Londoño', 'Zapata', 'Ospina', 'Arango', 'Henao', 'Mejía', 'Cano', 'Duque', 'Patiño', 'Giraldo'];
$st = fn (string $sql) => $pdo->prepare($sql);
$insCli = $st('INSERT INTO cliente (tipo_cliente,tipo_documento,documento,nombres,apellidos,telefono,correo,autoriza_datos,fecha_autorizacion,activo,creado_en) VALUES (?,?,?,?,?,?,?,1,?,1,?)');
$insUb = $st('INSERT INTO ubicacion (id_cliente,alias,direccion,id_municipio,referencia,contacto_nombre,contacto_telefono,activo,creado_en) VALUES (?,?,?,?,?,?,?,1,?)');
$insSis = $st('INSERT INTO sistema (id_ubicacion,id_tipo_sistema,cantidad,capacidad_m3,descripcion,activo) VALUES (?,?,1,?,NULL,1)');
$ubs = [];
for ($i = 1; $i <= 1000; $i++) {
    $n = $nombres[array_rand($nombres)]; $a = $apes[array_rand($apes)] . ' ' . $apes[array_rand($apes)];
    $insCli->execute(['residencial', 'CC', (string) (3000000 + $i), $n, $a, '3' . str_pad((string) (100000000 + $i), 9, '0'), "carga$i@demo.test", $now, $now]);
    $idC = (int) $pdo->lastInsertId();
    for ($k = 0; $k < 1 + ($i % 3 === 0 ? 1 : 0); $k++) {
        $insUb->execute([$idC, "Sede $k", "Calle " . mt_rand(1, 99) . " # " . mt_rand(1, 99) . "-" . mt_rand(1, 99), mt_rand(1, 12), null, "$n $a", '3' . str_pad((string) (200000000 + $i), 9, '0'), $now]);
        $idU = (int) $pdo->lastInsertId(); $ubs[] = [$idC, $idU];
        $insSis->execute([$idU, 1, 4.5]); $insSis->execute([$idU, 2, 0.8]);
    }
}
$insSol = $st('INSERT INTO solicitud (numero,id_cliente,id_ubicacion,id_estado,canal,fecha_preferida,franja,contacto_nombre,contacto_telefono,descripcion,id_tecnico,fecha_programada,creado_por,creado_en,actualizado_en) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,1,?,?)');
$insIt = $st('INSERT INTO solicitud_item (id_solicitud,id_tipo_servicio,id_sistema,nota) VALUES (?,?,?,NULL)');
$insH = $st('INSERT INTO historial_estado (id_solicitud,id_estado_anterior,id_estado_nuevo,id_usuario,observacion,fecha) VALUES (?,?,?,1,?,?)');
$insR = $st('INSERT INTO reporte_servicio (id_solicitud,id_tecnico,fecha_ejecucion,hora_inicio,hora_fin,recibido_por,documento_recibe,conductor,placa,observaciones,codigo_verificacion,creado_en) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
$insQ = $st('INSERT INTO reporte_cantidad (id_reporte,id_tipo_servicio,cantidad,unidad,detalle) VALUES (?,1,4.5,?,NULL)');
$insD = $st('INSERT INTO disposicion_final (id_reporte,sitio,numero_control,fecha_hora,tipo_residuo,cantidad,unidad,tiquete_bascula) VALUES (?,?,?,?,?,4.5,?,NULL)');
$pesos = [1 => 12, 2 => 8, 3 => 5, 4 => 65, 5 => 10]; // % por estado
$finalizadas = [];
for ($i = 1; $i <= 5000; $i++) {
    [$idC, $idU] = $ubs[array_rand($ubs)];
    $r = mt_rand(1, 100); $acum = 0; $est = 4; foreach ($pesos as $e => $p) { $acum += $p; if ($r <= $acum) { $est = $e; break; } }
    $f = date('Y-m-d', strtotime('-' . mt_rand(0, 365) . ' days'));
    $tec = $est >= 2 && $est <= 4 ? mt_rand(2, 3) : null;
    $insSol->execute([sprintf('S-2025-%05d', $i), $idC, $idU, $est, ['web', 'telefono', 'whatsapp', 'presencial'][mt_rand(0, 3)], $f, 'cualquiera', 'Contacto ' . $i, '3001112233', null, $tec, $tec ? $f : null, $f . ' 09:00:00', $f . ' 10:00:00']);
    $id = (int) $pdo->lastInsertId();
    $insIt->execute([$id, 1, null]);
    $insH->execute([$id, null, 1, 'Registrada', $f . ' 09:00:00']);
    if ($est >= 2 && $est <= 4) { $insH->execute([$id, 1, 2, 'Asignada', $f . ' 10:00:00']); }
    if ($est >= 3 && $est <= 4) { $insH->execute([$id, 2, 3, 'En ejecución', $f . ' 11:00:00']); }
    if ($est === 4) {
        $insH->execute([$id, 3, 4, 'Finalizada', $f . ' 12:00:00']);
        $insR->execute([$id, $tec, $f, '08:00', '09:30', 'Quien Recibe', '123456', 'Conductor', 'ABC123', null, strtoupper(substr(md5((string) $i), 0, 12)), $f . ' 12:00:00']);
        $idR = (int) $pdo->lastInsertId(); $insQ->execute([$idR, 'm3']); $insD->execute([$idR, 'Planta', 'CD-' . $i, $f . ' 11:00:00', 'Lodos', 'm3']); $finalizadas[] = $id;
    }
    if ($est === 5) { $insH->execute([$id, 1, 5, 'Cancelada: prueba', $f . ' 10:30:00']); }
}
$pdo->commit();
$pdo->exec('ANALYZE');
$vol = ['clientes' => (int) $pdo->query('SELECT COUNT(*) FROM cliente')->fetchColumn(), 'solicitudes' => (int) $pdo->query('SELECT COUNT(*) FROM solicitud')->fetchColumn(),
    'historial' => (int) $pdo->query('SELECT COUNT(*) FROM historial_estado')->fetchColumn(), 'finalizadas' => count($finalizadas)];
printf("Volumen de la prueba: %d clientes, %d solicitudes, %d filas de historial, %d finalizadas\n", $vol['clientes'], $vol['solicitudes'], $vol['historial'], $vol['finalizadas']);

// ---- Servidor (4 procesos para la prueba concurrente)
if (@fsockopen('127.0.0.1', 8091, $en, $es, 0.3)) { fwrite(STDERR, "El puerto 8091 ya está ocupado (¿quedó un servidor de una ejecución anterior?). Ciérrelo y repita.\n"); exit(2); }
$cmd = sprintf((PHP_OS_FAMILY === 'Windows' ? '' : 'PHP_CLI_SERVER_WORKERS=4 exec ') . '%s -d session.save_path=%s -S 127.0.0.1:8091 -t %s %s', escapeshellarg(PHP_BINARY), escapeshellarg("$tmp/sesiones"), escapeshellarg("$raiz/public"), escapeshellarg("$raiz/public/index.php"));
$proc = proc_open($cmd, [1 => ['file', "$tmp/servidor.log", 'w'], 2 => ['file', "$tmp/servidor.log", 'a']], $pipes, $raiz, null);
register_shutdown_function(function () use ($proc) { if (is_resource($proc)) { proc_terminate($proc); proc_close($proc); } });
for ($i = 0; $i < 50; $i++) { if (@file_get_contents('http://127.0.0.1:8091/salud')) { break; } usleep(100000); }

$base = 'http://127.0.0.1:8091';
$adm = new Navegador($base);
function pct(array $v, float $p): float { sort($v); return $v[(int) max(0, ceil($p / 100 * count($v)) - 1)]; }
$mide = function (string $nombre, callable $peticion, int $n, array $reqs) use (&$resultados) {
    $t = []; $err = 0;
    for ($i = 0; $i < $n; $i++) { $r = $peticion($i); if ($r['codigo'] >= 400) { $err++; } $t[] = $r['ms']; }
    $resultados[] = ['prueba' => $nombre, 'n' => $n, 'p50_ms' => round(pct($t, 50), 1), 'p95_ms' => round(pct($t, 95), 1), 'max_ms' => round(max($t), 1), 'media_ms' => round(array_sum($t) / count($t), 1), 'errores' => $err, 'requisitos' => $reqs];
    printf("  %-48s n=%-4d p50=%7.1f  p95=%7.1f  máx=%7.1f ms  errores=%d\n", $nombre, $n, pct($t, 50), pct($t, 95), max($t), $err);
};
$resultados = [];
echo "\nSecuencial (un usuario):\n";
$mide('Inicio de sesión (bcrypt)', function () use ($base) { $n = new Navegador($base); return $n->entrar('admin@demo.green.test', 'Demo2026*'); }, 20, ['RNF-02']);
$adm->entrar('admin@demo.green.test', 'Demo2026*');
$ids = array_column($pdo->query('SELECT id_solicitud FROM solicitud ORDER BY RANDOM() LIMIT 100')->fetchAll(PDO::FETCH_ASSOC), 'id_solicitud');
$nums = array_column($pdo->query('SELECT numero FROM solicitud ORDER BY RANDOM() LIMIT 100')->fetchAll(PDO::FETCH_ASSOC), 'numero');
$mide('Tablero de inicio (conteo por estado + recientes)', fn () => $adm->get('/'), 100, ['RF-032', 'RNF-02']);
$mide('Listado de solicitudes, página 1', fn () => $adm->get('/solicitudes'), 100, ['RF-031', 'RNF-02']);
$mide('Listado de solicitudes, página 50 de 334', fn () => $adm->get('/solicitudes?pagina=50'), 100, ['RF-031', 'RNF-02']);
$mide('Búsqueda de solicitudes por número', fn ($i) => $adm->get('/solicitudes?q=' . $nums[$i % 100]), 100, ['RF-031', 'RNF-02']);
$mide('Búsqueda por texto del cliente («Gómez»)', fn () => $adm->get('/solicitudes?q=G%C3%B3mez'), 100, ['RF-031', 'RNF-02']);
$mide('Filtro por estado y rango de fechas', fn () => $adm->get('/solicitudes?estado=4&desde=2025-01-01&hasta=2026-12-31&tecnico=2'), 100, ['RF-031', 'RNF-02']);
$mide('Detalle de una solicitud', fn ($i) => $adm->get('/solicitudes/' . $ids[$i % 100]), 100, ['RF-038', 'RNF-02']);
$mide('Listado de clientes, página 1', fn () => $adm->get('/clientes'), 100, ['RF-015', 'RNF-02']);
$mide('Búsqueda de clientes por documento', fn ($i) => $adm->get('/clientes?q=' . (3000000 + 1 + ($i * 7) % 1000)), 100, ['RF-015', 'RNF-02']);
$mide('Ficha del cliente con sedes e historial', fn ($i) => $adm->get('/clientes/' . (9 + ($i * 7) % 1000)), 100, ['RF-016', 'RNF-02']);
$fin = array_column($pdo->query('SELECT id_solicitud FROM solicitud WHERE id_estado=4 ORDER BY RANDOM() LIMIT 50')->fetchAll(PDO::FETCH_ASSOC), 'id_solicitud');
$mide('Generación de la constancia en PDF', fn ($i) => $adm->get('/solicitudes/' . $fin[$i % 50] . '/constancia.pdf'), 50, ['RF-046', 'RNF-03']);
$mide('Registro de una solicitud nueva (escritura)', function ($i) use ($adm) {
    return $adm->post('/solicitudes', ['id_cliente' => 1, 'id_ubicacion' => 1, 'servicios' => [1], 'fecha_preferida' => date('Y-m-d', strtotime('+3 days')), 'franja' => 'tarde', 'contacto_nombre' => 'Carga', 'contacto_telefono' => '3001112233', 'canal' => 'telefono']);
}, 50, ['RF-023', 'RNF-02']);

echo "\nConcurrente (10 usuarios a la vez, 4 procesos del servidor):\n";
$usuarios = []; for ($u = 0; $u < 10; $u++) { $nv = new Navegador($base); $nv->entrar('admin@demo.green.test', 'Demo2026*'); $usuarios[] = $nv; }
$rutas = ['/', '/solicitudes', '/solicitudes?q=G%C3%B3mez', '/clientes', '/solicitudes/' . $ids[0], '/solicitudes?estado=4&tecnico=2'];
$tiempos = []; $errores = 0; $t0 = hrtime(true); $total = 0;
for ($ronda = 0; $ronda < 20; $ronda++) {
    $mh = curl_multi_init(); $hs = [];
    foreach ($usuarios as $k => $nv) {
        $ch = curl_init($base . $rutas[($ronda + $k) % count($rutas)]); curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIE => $nv->cookie, CURLOPT_TIMEOUT => 30]);
        curl_multi_add_handle($mh, $ch); $hs[] = $ch;
    }
    do { curl_multi_exec($mh, $act); if ($act) { curl_multi_select($mh, 0.2); } } while ($act);
    foreach ($hs as $ch) { $tiempos[] = curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000; if (curl_getinfo($ch, CURLINFO_RESPONSE_CODE) >= 400) { $errores++; } $total++; curl_multi_remove_handle($mh, $ch); }
    curl_multi_close($mh);
}
$dur = (hrtime(true) - $t0) / 1e9;
$conc = ['usuarios' => 10, 'peticiones' => $total, 'p50_ms' => round(pct($tiempos, 50), 1), 'p95_ms' => round(pct($tiempos, 95), 1), 'max_ms' => round(max($tiempos), 1), 'errores' => $errores, 'peticiones_por_s' => round($total / $dur, 1)];
printf("  %d peticiones, p50=%.1f ms, p95=%.1f ms, máx=%.1f ms, errores=%d, %.1f peticiones/s\n", $total, $conc['p50_ms'], $conc['p95_ms'], $conc['max_ms'], $errores, $conc['peticiones_por_s']);

$peor = max(array_column(array_filter($resultados, fn ($r) => !str_contains($r['prueba'], 'bcrypt') && !str_contains($r['prueba'], 'PDF') && !str_contains($r['prueba'], 'escritura')), 'p95_ms'));
$pdf = array_values(array_filter($resultados, fn ($r) => str_contains($r['prueba'], 'PDF')))[0];
$informe = ['fecha' => date('c'), 'entorno' => 'Servidor embebido de PHP ' . PHP_VERSION . ' (4 procesos en la prueba concurrente), SQLite local, contenedor de pruebas; no equivale a un hosting con MySQL',
    'volumen' => $vol, 'secuencial' => $resultados, 'concurrente' => $conc, 'objetivos' => ['RNF-02_p95_max_ms' => 2000, 'RNF-03_pdf_max_ms' => 3000],
    'cumple_RNF02' => $peor < 2000 && $conc['p95_ms'] < 2000, 'peor_p95_pantallas_ms' => $peor, 'cumple_RNF03' => $pdf['p95_ms'] < 3000];
file_put_contents(__DIR__ . '/resultados/rendimiento.json', json_encode($informe, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
printf("\nRNF-02 (p95 < 2000 ms en pantallas principales, secuencial y concurrente): %s (peor p95 secuencial %.1f ms, concurrente %.1f ms)\nRNF-03 (PDF < 3000 ms): %s (p95 %.1f ms)\n",
    $informe['cumple_RNF02'] ? 'CUMPLE' : 'NO CUMPLE', $peor, $conc['p95_ms'], $informe['cumple_RNF03'] ? 'CUMPLE' : 'NO CUMPLE', $pdf['p95_ms']);
