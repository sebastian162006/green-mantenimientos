<?php
declare(strict_types=1);

/**
 * Pruebas de sistema, integración y seguridad contra la aplicación en ejecución
 * (servidor PHP real, base de datos de pruebas con datos sintéticos).
 * Variables esperadas: BASE (URL), DB_SQLITE (ruta de la base de pruebas).
 */

$BASE = getenv('PRUEBAS_BASE') ?: 'http://127.0.0.1:8090';
$db = new PDO('sqlite:' . getenv('DB_SQLITE'));
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$q = fn (string $sql, array $p = []) => (function () use ($db, $sql, $p) { $s = $db->prepare($sql); $s->execute($p); return $s->fetchAll(); })();
$val = fn (string $sql, array $p = []) => (function () use ($db, $sql, $p) { $s = $db->prepare($sql); $s->execute($p); $v = $s->fetchColumn(); return $v === false ? null : $v; })();
const CLAVE = 'Demo2026*';
$hoy = date('Y-m-d');
$dia = fn (int $n): string => date('Y-m-d', strtotime(($n >= 0 ? '+' : '') . "$n days"));

function sesion(string $base, string $correo): Navegador
{
    $n = new Navegador($base);
    $r = $n->entrar($correo, CLAVE);
    Marco::igual(302, $r['codigo'], "login de $correo");
    return $n;
}
function idDe(?string $ubicacion): int
{
    Marco::verdad($ubicacion !== null && preg_match('#/(\d+)(?:\?|$)#', $ubicacion, $m) === 1, 'se esperaba redirección a un recurso con id, fue: ' . var_export($ubicacion, true));
    return (int) $m[1];
}
/** Crea una solicitud como el actor indicado y devuelve su id. */
function solicitar(Navegador $n, int $idCliente, int $idUbic, array $servicios, string $fecha, array $extra = []): int
{
    $d = ['id_cliente' => $idCliente, 'id_ubicacion' => $idUbic, 'servicios' => $servicios, 'fecha_preferida' => $fecha, 'franja' => 'cualquiera',
        'contacto_nombre' => 'Persona de Prueba', 'contacto_telefono' => '3005550101', 'descripcion' => ''] + $extra;
    $r = $n->post('/solicitudes', $d);
    Marco::igual(302, $r['codigo'], 'registro de solicitud');
    return idDe($r['ubicacion']);
}
function estadoDe(PDO $db, int $id): string
{
    $s = $db->prepare('SELECT es.nombre FROM solicitud s JOIN estado_solicitud es ON es.id_estado=s.id_estado WHERE s.id_solicitud=?');
    $s->execute([$id]);
    return (string) $s->fetchColumn();
}
function reporteOk(int $j = 0, array $over = []): array
{
    return $over + ['fecha_ejecucion' => date('Y-m-d'), 'hora_inicio' => '08:00', 'hora_fin' => '09:30', 'recibido_por' => 'Quien Recibe', 'documento_recibe' => '1020304050',
        'conductor' => 'Conductor Uno', 'placa' => 'abc123', 'observaciones' => '', 'cant' => ['4.5'], 'uni' => ['m3'], 'detalle' => [''],
        'disp_sitio' => ['Planta de pruebas'], 'disp_control' => ['CD-1'], 'disp_fecha' => [date('Y-m-d') . 'T11:00'], 'disp_tipo' => ['Lodos'], 'disp_cant' => ['4.5'], 'disp_uni' => ['m3'], 'disp_tiquete' => ['']];
}

$adm = sesion($BASE, 'admin@demo.green.test');
$t1 = sesion($BASE, 'tecnico1@demo.green.test');
$t2 = sesion($BASE, 'tecnico2@demo.green.test');
$elena = sesion($BASE, 'elena.vargas@demo.test');
$jorge = sesion($BASE, 'jorge.henao@demo.test');
$empT1 = (int) $val("SELECT id_empleado FROM usuario WHERE correo='tecnico1@demo.green.test'");
$empT2 = (int) $val("SELECT id_empleado FROM usuario WHERE correo='tecnico2@demo.green.test'");
$cElena = (int) $val("SELECT id_cliente FROM usuario WHERE correo='elena.vargas@demo.test'");
$cJorge = (int) $val("SELECT id_cliente FROM usuario WHERE correo='jorge.henao@demo.test'");
$uElena = (int) $val('SELECT id_ubicacion FROM ubicacion WHERE id_cliente=? ORDER BY 1 LIMIT 1', [$cElena]);
$uJorge = (int) $val('SELECT id_ubicacion FROM ubicacion WHERE id_cliente=? ORDER BY 1 LIMIT 1', [$cJorge]);
const POZO = 1, TRAMPA = 2, TANQUE = 3, INSTAL = 4;

Marco::$tipo = 'funcional';
echo "\nPruebas funcionales y de sistema\n";

Marco::caso('PF-01', ['RF-001', 'RF-002', 'RF-008', 'RNF-16'], 'Registro de cliente: contraseña débil, duplicados y sin autorización se rechazan; el dato válido crea la cuenta', function () use ($BASE, $q, $val) {
    $n = new Navegador($BASE);
    $base = ['tipo_cliente' => 'residencial', 'tipo_documento' => 'CC', 'documento' => '5550001', 'nombres' => 'Marina', 'apellidos' => 'Prueba Uno', 'telefono' => '3005550001',
        'correo' => 'marina.prueba@demo.test', 'clave' => 'Segura2026', 'clave2' => 'Segura2026', 'autoriza_datos' => '1'];
    $antes = (int) $val('SELECT COUNT(*) FROM cliente');
    foreach ([['clave' => 'corta1A', 'clave2' => 'corta1A'], ['clave2' => 'Otra2026xx'], ['autoriza_datos' => ''], ['correo' => 'no-es-correo'], ['telefono' => '123'], ['documento' => '1'], ['correo' => 'elena.vargas@demo.test'], ['documento' => '2000000011']] as $mala) {
        $r = $n->post('/registro', array_merge($base, $mala));
        Marco::igual(302, $r['codigo']); Marco::contiene((string) $r['ubicacion'], '/registro', 'debe volver al formulario con ' . json_encode($mala));
    }
    Marco::igual($antes, (int) $val('SELECT COUNT(*) FROM cliente'), 'ningún registro inválido debe guardarse');
    $r = $n->post('/registro', $base);
    Marco::contiene((string) $r['ubicacion'], '/login');
    Marco::igual($antes + 1, (int) $val('SELECT COUNT(*) FROM cliente'));
    $c = $q("SELECT autoriza_datos, fecha_autorizacion FROM cliente WHERE documento='5550001'")[0];
    Marco::igual(1, (int) $c['autoriza_datos']); Marco::verdad($c['fecha_autorizacion'] !== null, 'debe quedar la fecha de autorización');
});

Marco::caso('PF-02', ['RF-003', 'RF-005'], 'Inicio y cierre de sesión; el mensaje de error no distingue entre usuario inexistente y clave errónea', function () use ($BASE) {
    $n = new Navegador($BASE);
    $r = $n->entrar('elena.vargas@demo.test', CLAVE);
    Marco::igual(302, $r['codigo']); Marco::igual('/', parse_url($r['ubicacion'], PHP_URL_PATH));
    Marco::igual(200, $n->get('/')['codigo']);
    $n->post('/logout');
    $r = $n->get('/');
    Marco::igual(302, $r['codigo'], 'tras cerrar sesión se pide autenticarse'); Marco::contiene((string) $r['ubicacion'], '/login');
    $a = new Navegador($BASE); $b = new Navegador($BASE);
    $a->entrar('no-existe@demo.test', 'Cualquiera1'); $pa = $a->get('/login')['cuerpo'];
    $b->entrar('elena.vargas@demo.test', 'ClaveErronea1'); $pb = $b->get('/login')['cuerpo'];
    Marco::contiene($pa, 'Correo o contraseña incorrectos'); Marco::contiene($pb, 'Correo o contraseña incorrectos');
});

Marco::caso('PF-03', ['RF-004'], 'Bloqueo de la cuenta tras 5 intentos fallidos: la clave correcta tampoco entra mientras dura el bloqueo', function () use ($BASE, $q) {
    $n = new Navegador($BASE);
    for ($i = 1; $i <= 5; $i++) { $n->entrar('jorge.henao@demo.test', 'Equivocada' . $i); }
    $r = $n->entrar('jorge.henao@demo.test', CLAVE);
    Marco::igual(302, $r['codigo']); Marco::contiene((string) $r['ubicacion'], '/login', 'debe seguir en el login');
    Marco::contiene($n->get('/login')['cuerpo'], 'bloqueada', 'mensaje de bloqueo');
    $u = $q("SELECT bloqueado_hasta FROM usuario WHERE correo='jorge.henao@demo.test'")[0];
    Marco::verdad($u['bloqueado_hasta'] > date('Y-m-d H:i:s'), 'bloqueado_hasta en el futuro');
    $q("UPDATE usuario SET bloqueado_hasta=NULL, intentos_fallidos=0 WHERE correo='jorge.henao@demo.test'");
    Marco::igual(302, $n->entrar('jorge.henao@demo.test', CLAVE)['codigo']);
    Marco::igual(200, $n->get('/')['codigo'], 'vuelve a entrar al desbloquearse');
});

Marco::caso('PF-04', ['RF-006', 'RF-007'], 'Recuperación de contraseña: enlace de un solo uso, vigencia de 1 h y respuesta idéntica exista o no la cuenta', function () use ($BASE, $q, $db) {
    $mail = __DIR__ . '/../storage/mail';
    foreach (glob("$mail/*.txt") ?: [] as $f) { unlink($f); }
    $n = new Navegador($BASE);
    $r1 = $n->post('/recuperar', ['correo' => 'no-existe@demo.test']); $m1 = $n->get('/login')['cuerpo'];
    Marco::igual([], glob("$mail/*.txt") ?: [], 'no se envía nada si la cuenta no existe');
    $r2 = $n->post('/recuperar', ['correo' => 'jorge.henao@demo.test']); $m2 = $n->get('/login')['cuerpo'];
    Marco::igual($r1['ubicacion'], $r2['ubicacion']);
    preg_match('/Si el correo está registrado[^<]*/', $m1, $a); preg_match('/Si el correo está registrado[^<]*/', $m2, $b);
    Marco::igual($a[0] ?? 'x', $b[0] ?? 'y', 'mismo mensaje');
    $f = glob("$mail/*.txt"); Marco::igual(1, count($f), 'un correo para la cuenta existente');
    Marco::verdad(preg_match('/token=([0-9a-f]+)/', file_get_contents($f[0]), $t) === 1, 'el correo trae el enlace');
    $token = $t[1];
    Marco::igual(200, $n->get('/restablecer?token=' . $token)['codigo']);
    $r = $n->post('/restablecer', ['token' => $token, 'clave' => 'debil', 'clave2' => 'debil']);
    Marco::contiene((string) $r['ubicacion'], '/restablecer', 'clave débil rechazada');
    $r = $n->post('/restablecer', ['token' => $token, 'clave' => 'NuevaClave2026', 'clave2' => 'NuevaClave2026']);
    Marco::contiene((string) $r['ubicacion'], '/login');
    Marco::igual(302, (new Navegador($BASE))->entrar('jorge.henao@demo.test', 'NuevaClave2026')['codigo']);
    Marco::contiene((string) $n->get('/restablecer?token=' . $token)['ubicacion'], '/recuperar', 'el enlace usado ya no sirve');
    $n->post('/recuperar', ['correo' => 'jorge.henao@demo.test']);
    $f = glob("$mail/*.txt"); sort($f); preg_match('/token=([0-9a-f]+)/', file_get_contents(end($f)), $t2);
    $s = $db->prepare('UPDATE token_recuperacion SET expira_en=? WHERE 1=1'); $s->execute([date('Y-m-d H:i:s', time() - 60)]);
    Marco::contiene((string) $n->get('/restablecer?token=' . $t2[1])['ubicacion'], '/recuperar', 'el enlace vencido no sirve');
    $db->exec("UPDATE usuario SET clave_hash='" . password_hash(CLAVE, PASSWORD_BCRYPT) . "' WHERE correo='jorge.henao@demo.test'");
});

Marco::caso('PF-05', ['RF-011', 'RF-012', 'RF-013', 'RF-014', 'RF-015'], 'Administración: alta, validación, edición, inactivación y búsqueda de clientes', function () use ($adm, $q, $val) {
    $nuevo = ['tipo_cliente' => 'comercial', 'tipo_documento' => 'NIT', 'documento' => '9005550002', 'nombres' => 'Ferretería La Esquina', 'apellidos' => '', 'telefono' => '6045550102', 'correo' => 'contacto@laesquina.demo.test', 'autoriza_datos' => '1'];
    foreach ([['documento' => '2000000011'], ['correo' => 'x'], ['telefono' => '1'], ['autoriza_datos' => ''], ['nombres' => '']] as $mala) {
        $r = $adm->post('/clientes', array_merge($nuevo, $mala));
        Marco::contiene((string) $r['ubicacion'], '/clientes/nuevo', 'datos inválidos ' . json_encode($mala));
    }
    Marco::igual(0, (int) $val("SELECT COUNT(*) FROM cliente WHERE documento='9005550002'"));
    $r = $adm->post('/clientes', $nuevo); $id = idDe($r['ubicacion']);
    $r = $adm->post("/clientes/$id", array_merge($nuevo, ['telefono' => '6045550199', 'nombres' => 'Ferretería La Esquina SAS']));
    Marco::igual("/clientes/$id", $r['ubicacion']);
    Marco::igual('6045550199', $val('SELECT telefono FROM cliente WHERE id_cliente=?', [$id]));
    $lista = $adm->get('/clientes?q=9005550002')['cuerpo'];
    Marco::contiene($lista, 'Ferretería La Esquina SAS'); Marco::noContiene($lista, 'Elena Vargas');
    Marco::contiene($adm->get('/clientes?q=laesquina.demo')['cuerpo'], 'Ferretería La Esquina SAS', 'búsqueda por correo');
    $adm->post("/clientes/$id/estado");
    Marco::igual(0, (int) $val('SELECT activo FROM cliente WHERE id_cliente=?', [$id]));
    Marco::noContiene($adm->get('/clientes?q=9005550002')['cuerpo'], 'Ferretería La Esquina SAS', 'no aparece entre activos');
    Marco::contiene($adm->get('/clientes?q=9005550002&estado=inactivos')['cuerpo'], 'Ferretería La Esquina SAS', 'aparece entre inactivos');
    $r = $adm->get("/solicitudes/nueva?cliente=$id"); Marco::igual(302, $r['codigo'], 'no se solicita a nombre de un cliente inactivo');
    $adm->post("/clientes/$id/estado");
    Marco::igual(1, (int) $val('SELECT activo FROM cliente WHERE id_cliente=?', [$id]), 'reactivado');
});

Marco::caso('PF-06', ['RF-017', 'RF-018', 'RF-019'], 'Sedes y sistemas: la administración y el cliente los registran; el cliente solo ve los suyos', function () use ($adm, $elena, $jorge, $cElena, $cJorge, $val) {
    $muni = (int) $val("SELECT id_municipio FROM municipio WHERE nombre='Envigado'");
    $sede = ['alias' => 'Bodega Prueba', 'direccion' => 'Carrera 43A # 30-15 bodega 2', 'id_municipio' => $muni, 'referencia' => 'Junto al taller', 'contacto_nombre' => 'Rosa Prueba', 'contacto_telefono' => '3005550133',
        'sis_tipo' => [(string) TRAMPA, ''], 'sis_cant' => ['1', '1'], 'sis_cap' => ['0.8', ''], 'sis_desc' => ['', '']];
    $r = $adm->post("/clientes/$cElena/ubicaciones", array_merge($sede, ['sis_tipo' => ['', '']]));
    Marco::contiene((string) $r['ubicacion'], '/ubicaciones/nueva', 'una sede sin sistema se rechaza');
    $r = $adm->post("/clientes/$cElena/ubicaciones", array_merge($sede, ['direccion' => 'x']));
    Marco::contiene((string) $r['ubicacion'], '/ubicaciones/nueva', 'dirección demasiado corta');
    $antes = (int) $val('SELECT COUNT(*) FROM ubicacion WHERE id_cliente=?', [$cElena]);
    $adm->post("/clientes/$cElena/ubicaciones", $sede);
    Marco::igual($antes + 1, (int) $val('SELECT COUNT(*) FROM ubicacion WHERE id_cliente=?', [$cElena]));
    Marco::igual(1, (int) $val("SELECT COUNT(*) FROM sistema s JOIN ubicacion u ON u.id_ubicacion=s.id_ubicacion WHERE u.alias='Bodega Prueba' AND s.id_tipo_sistema=?", [TRAMPA]));
    $r = $jorge->post('/mis-direcciones', array_merge($sede, ['alias' => 'Sede de Jorge']));
    Marco::igual('/solicitudes/nueva', $r['ubicacion'], 'el cliente registra su sede y sigue al formulario de solicitud');
    Marco::igual(1, (int) $val("SELECT COUNT(*) FROM ubicacion WHERE alias='Sede de Jorge' AND id_cliente=?", [$cJorge]));
    $pagina = $jorge->get('/mis-direcciones')['cuerpo'];
    Marco::contiene($pagina, 'Sede de Jorge'); Marco::noContiene($pagina, 'Casa campestre'); Marco::noContiene($pagina, 'Bodega Prueba');
    Marco::igual(403, $adm->get('/mis-direcciones')['codigo'], 'la ruta es solo del rol cliente');
});

Marco::caso('PF-07', ['RF-020', 'RF-021', 'RF-022'], 'Empleados: alta con acceso, el técnico nuevo ingresa; al inactivarlo pierde el acceso', function () use ($adm, $BASE, $val) {
    $e = ['documento' => '1000000099', 'nombres' => 'Julián', 'apellidos' => 'Prueba Técnico', 'telefono' => '3005550199', 'correo' => 'julian.tecnico@demo.test', 'id_tipo_empleado' => '3', 'crear_acceso' => '1', 'clave_temporal' => 'Temporal2026'];
    foreach ([['documento' => '1000000002'], ['correo' => 'tecnico1@demo.green.test'], ['clave_temporal' => 'abc'], ['nombres' => '']] as $malo) {
        Marco::contiene((string) $adm->post('/empleados', array_merge($e, $malo))['ubicacion'], '/empleados/nuevo', json_encode($malo));
    }
    Marco::igual('/empleados', $adm->post('/empleados', $e)['ubicacion']);
    $id = (int) $val("SELECT id_empleado FROM empleado WHERE correo='julian.tecnico@demo.test'");
    $nuevo = new Navegador($BASE);
    Marco::igual(302, $nuevo->entrar('julian.tecnico@demo.test', 'Temporal2026')['codigo']);
    Marco::contiene($nuevo->get('/solicitudes')['cuerpo'], 'Mis servicios', 've el menú de técnico');
    $adm->post("/empleados/$id", array_merge($e, ['telefono' => '3005550188']));
    Marco::igual('3005550188', $val('SELECT telefono FROM empleado WHERE id_empleado=?', [$id]));
    $adm->post("/empleados/$id/estado");
    $otro = new Navegador($BASE);
    $otro->entrar('julian.tecnico@demo.test', 'Temporal2026');
    Marco::contiene((string) $otro->get('/')['ubicacion'], '/login', 'el empleado inactivo no puede entrar');
    Marco::igual(302, $nuevo->get('/')['codigo'], 'su sesión abierta también se invalida');
});

Marco::caso('PF-08', ['RF-023', 'RF-027', 'RF-028', 'RF-029'], 'La administración registra solicitudes por teléfono y WhatsApp a nombre del cliente; el número es consecutivo y único', function () use ($adm, $cElena, $uElena, $dia, $val) {
    $a = solicitar($adm, $cElena, $uElena, [POZO], $dia(3), ['canal' => 'telefono']);
    $b = solicitar($adm, $cElena, $uElena, [POZO], $dia(4), ['canal' => 'whatsapp']);
    $na = (string) $val('SELECT numero FROM solicitud WHERE id_solicitud=?', [$a]); $nb = (string) $val('SELECT numero FROM solicitud WHERE id_solicitud=?', [$b]);
    Marco::verdad(preg_match('/^S-' . date('Y') . '-\d{5}$/', $na) === 1, "formato del número: $na");
    Marco::igual((int) substr($na, -5) + 1, (int) substr($nb, -5), 'consecutivo');
    Marco::igual('telefono', $val('SELECT canal FROM solicitud WHERE id_solicitud=?', [$a])); Marco::igual('whatsapp', $val('SELECT canal FROM solicitud WHERE id_solicitud=?', [$b]));
    Marco::igual('Registrada', estadoDe($GLOBALS['db'], $a));
    Marco::igual(1, (int) $val('SELECT COUNT(*) FROM historial_estado WHERE id_solicitud=?', [$a]), 'nace con su primera fila de historial');
    Marco::igual((int) $val('SELECT COUNT(*) FROM solicitud'), (int) $val('SELECT COUNT(DISTINCT numero) FROM solicitud'), 'los números no se repiten');
});

Marco::caso('PF-09', ['RF-024', 'RNF-06'], 'Solicitudes incompletas: 12 variantes con un dato obligatorio faltante o inválido se rechazan, ninguna se guarda y el formulario conserva lo escrito', function () use ($adm, $elena, $cElena, $uElena, $dia, $val, $BASE) {
    $ok = ['id_cliente' => $cElena, 'id_ubicacion' => $uElena, 'servicios' => [POZO], 'fecha_preferida' => $dia(5), 'franja' => 'cualquiera', 'contacto_nombre' => 'Persona', 'contacto_telefono' => '3005550101', 'descripcion' => ''];
    $variantes = [
        'sin sede' => ['id_ubicacion' => ''], 'sin servicio' => ['servicios' => []], 'sin fecha' => ['fecha_preferida' => ''], 'sin contacto' => ['contacto_nombre' => ''],
        'sin teléfono' => ['contacto_telefono' => ''], 'teléfono inválido' => ['contacto_telefono' => '123'], 'fecha mal formada' => ['fecha_preferida' => '31/12/2026'],
        'franja inválida' => ['franja' => 'noche'], 'servicio inexistente' => ['servicios' => [9999]], 'sede ajena' => ['id_ubicacion' => 1 + (int) $val('SELECT MAX(id_ubicacion) FROM ubicacion')],
        'descripción excesiva' => ['descripcion' => str_repeat('x', 501)], 'contacto excesivo' => ['contacto_nombre' => str_repeat('n', 81)],
    ];
    $antes = (int) $val('SELECT COUNT(*) FROM solicitud'); $rechazadas = 0;
    foreach ($variantes as $nombre => $cambio) {
        $actor = $adm; $r = $actor->post('/solicitudes', array_merge($ok, $cambio));
        Marco::igual(302, $r['codigo'], $nombre);
        Marco::contiene((string) $r['ubicacion'], '/solicitudes/nueva', "«{$nombre}» debe volver al formulario");
        $pag = $actor->get((string) $r['ubicacion'])['cuerpo'];
        Marco::contiene($pag, 'campo(s) con problemas', "«{$nombre}» debe mostrar el aviso");
        $rechazadas++;
    }
    Marco::igual($antes, (int) $val('SELECT COUNT(*) FROM solicitud'), 'no se guardó ninguna solicitud incompleta');
    Marco::igual(12, $rechazadas);
    $r = $adm->post('/solicitudes', array_merge($ok, ['contacto_nombre' => '']));
    $pag = $adm->get((string) $r['ubicacion'])['cuerpo'];
    Marco::contiene($pag, 'campo-error', 'el error se muestra junto al campo'); Marco::contiene($pag, 'value="' . (new DateTime($ok['fecha_preferida']))->format('Y-m-d') . '"', 'conserva la fecha ya escrita');
    $r = $adm->post('/solicitudes', $ok); Marco::igual(302, $r['codigo']); Marco::verdad(preg_match('#/solicitudes/\d+$#', (string) $r['ubicacion']) === 1, 'la versión completa sí se acepta');
});

Marco::caso('PF-10', ['RF-025'], 'La fecha preferida anterior a hoy se rechaza; hoy y fechas futuras se aceptan', function () use ($adm, $cElena, $uElena, $dia, $val) {
    $antes = (int) $val('SELECT COUNT(*) FROM solicitud');
    $d = ['id_cliente' => $cElena, 'id_ubicacion' => $uElena, 'servicios' => [POZO], 'franja' => 'cualquiera', 'contacto_nombre' => 'P', 'contacto_telefono' => '3005550101', 'descripcion' => ''];
    foreach ([-1, -30, -365] as $n) { Marco::contiene((string) $adm->post('/solicitudes', $d + ['fecha_preferida' => $dia($n)])['ubicacion'], '/solicitudes/nueva', "$n días"); }
    Marco::igual($antes, (int) $val('SELECT COUNT(*) FROM solicitud'));
    foreach ([0, 1, 90] as $n) { Marco::verdad(preg_match('#/solicitudes/\d+$#', (string) $adm->post('/solicitudes', $d + ['fecha_preferida' => $dia($n)])['ubicacion']) === 1, "$n días debe aceptarse"); }
});

Marco::caso('PF-11', ['RF-026'], 'No se puede pedir un servicio si la sede no tiene registrado el sistema correspondiente (trampa de grasa en una sede que solo tiene tanques)', function () use ($jorge, $cJorge, $uJorge, $dia, $val) {
    $antes = (int) $val('SELECT COUNT(*) FROM solicitud');
    $r = $jorge->post('/solicitudes', ['id_ubicacion' => $uJorge, 'servicios' => [TRAMPA], 'fecha_preferida' => $dia(3), 'franja' => 'tarde', 'contacto_nombre' => 'Jorge', 'contacto_telefono' => '3005550101']);
    Marco::contiene((string) $r['ubicacion'], '/solicitudes/nueva');
    Marco::contiene($jorge->get((string) $r['ubicacion'])['cuerpo'], 'no tiene registrado un sistema', 'el mensaje explica qué falta');
    Marco::igual($antes, (int) $val('SELECT COUNT(*) FROM solicitud'));
    $r = $jorge->post('/solicitudes', ['id_ubicacion' => $uJorge, 'servicios' => [TANQUE, INSTAL], 'fecha_preferida' => $dia(3), 'franja' => 'tarde', 'contacto_nombre' => 'Jorge', 'contacto_telefono' => '3005550101']);
    Marco::verdad(preg_match('#/solicitudes/\d+$#', (string) $r['ubicacion']) === 1, 'tanque e instalaciones sí proceden');
    Marco::igual('web', $val('SELECT canal FROM solicitud WHERE id_solicitud=?', [idDe($r['ubicacion'])]), 'el canal del cliente es web aunque intente forzar otro');
});

Marco::caso('PF-12', ['RF-034', 'RF-035', 'RF-037'], 'Asignación y reasignación de técnico con fecha; cada cambio queda en el historial', function () use ($adm, $elena, $t1, $cElena, $uElena, $dia, $val, $empT1, $empT2) {
    $id = solicitar($elena, $cElena, $uElena, [POZO], $dia(4));
    Marco::contiene($adm->get("/solicitudes/$id")['cuerpo'], 'Asignar técnico');
    $r = $adm->post("/solicitudes/$id/asignar", ['id_tecnico' => '', 'fecha_programada' => $dia(4)]); Marco::igual("/solicitudes/$id", $r['ubicacion']); Marco::igual('Registrada', estadoDe($GLOBALS['db'], $id), 'sin técnico no se asigna');
    $adm->post("/solicitudes/$id/asignar", ['id_tecnico' => $empT1, 'fecha_programada' => $dia(-2)]); Marco::igual('Registrada', estadoDe($GLOBALS['db'], $id), 'fecha pasada no se asigna');
    $adm->post("/solicitudes/$id/asignar", ['id_tecnico' => 1, 'fecha_programada' => $dia(4)]); Marco::igual('Registrada', estadoDe($GLOBALS['db'], $id), 'un administrador no es técnico');
    $adm->post("/solicitudes/$id/asignar", ['id_tecnico' => $empT1, 'fecha_programada' => $dia(4), 'observacion' => 'Llevar manguera larga']);
    Marco::igual('Asignada', estadoDe($GLOBALS['db'], $id)); Marco::igual($empT1, (int) $val('SELECT id_tecnico FROM solicitud WHERE id_solicitud=?', [$id]));
    $adm->post("/solicitudes/$id/asignar", ['id_tecnico' => $empT2, 'fecha_programada' => $dia(5)]);
    Marco::igual($empT2, (int) $val('SELECT id_tecnico FROM solicitud WHERE id_solicitud=?', [$id]), 'reasignado'); Marco::igual('Asignada', estadoDe($GLOBALS['db'], $id));
    $h = $GLOBALS['db']->prepare('SELECT observacion FROM historial_estado WHERE id_solicitud=? ORDER BY id_historial'); $h->execute([$id]); $filas = $h->fetchAll(PDO::FETCH_COLUMN);
    Marco::igual(3, count($filas), 'registrada, asignada, reasignada'); Marco::contiene($filas[1], 'Llevar manguera larga'); Marco::contiene($filas[2], 'Reasignada');
    Marco::igual(403, $t1->post("/solicitudes/$id/asignar", ['id_tecnico' => $empT1, 'fecha_programada' => $dia(4)])['codigo'], 'el técnico no asigna');
});

Marco::caso('PF-13', ['RF-036', 'RF-009'], 'Transiciones inválidas por la interfaz: ninguna altera el estado', function () use ($adm, $elena, $jorge, $t1, $t2, $cElena, $uElena, $dia, $empT1, $empT2) {
    $db = $GLOBALS['db'];
    $id = solicitar($elena, $cElena, $uElena, [POZO], $dia(3));
    // Registrada: el técnico no puede iniciar; no hay reporte posible
    Marco::igual(403, $t1->post("/solicitudes/$id/iniciar")['codigo'], 'técnico no asignado no inicia');
    $adm->post("/solicitudes/$id/asignar", ['id_tecnico' => $empT1, 'fecha_programada' => $dia(3)]);
    Marco::igual(403, $t2->post("/solicitudes/$id/iniciar")['codigo'], 'otro técnico no inicia'); Marco::igual('Asignada', estadoDe($db, $id));
    Marco::contiene((string) $t1->get("/solicitudes/$id/reporte")['ubicacion'], "/solicitudes/$id", 'no hay reporte si no está en ejecución');
    $t1->post("/solicitudes/$id/reporte", reporteOk()); Marco::igual('Asignada', estadoDe($db, $id), 'no se finaliza sin iniciar');
    Marco::igual(403, $elena->post("/solicitudes/$id/asignar", ['id_tecnico' => $empT1, 'fecha_programada' => $dia(3)])['codigo'], 'el cliente no asigna');
    $elena->post("/solicitudes/$id/cancelar", ['observacion' => 'Ya no la necesito']); Marco::igual('Asignada', estadoDe($db, $id), 'el cliente no cancela una asignada');
    $t1->post("/solicitudes/$id/iniciar"); Marco::igual('En ejecución', estadoDe($db, $id));
    $t1->post("/solicitudes/$id/iniciar"); Marco::igual('En ejecución', estadoDe($db, $id), 'iniciar dos veces no cambia nada');
    $adm->post("/solicitudes/$id/asignar", ['id_tecnico' => $empT2, 'fecha_programada' => $dia(3)]); Marco::igual($empT1, (int) $GLOBALS['db']->query("SELECT id_tecnico FROM solicitud WHERE id_solicitud=$id")->fetchColumn(), 'no se reasigna en ejecución');
    $t1->post("/solicitudes/$id/reporte", reporteOk()); Marco::igual('Finalizada', estadoDe($db, $id));
    foreach ([[$adm, 'cancelar', ['observacion' => 'Cancelar finalizada']], [$adm, 'asignar', ['id_tecnico' => $empT2, 'fecha_programada' => $dia(3)]], [$t1, 'iniciar', []]] as [$actor, $accion, $datos]) {
        $actor->post("/solicitudes/$id/$accion", $datos); Marco::igual('Finalizada', estadoDe($db, $id), "$accion sobre una finalizada");
    }
    Marco::igual(0, (int) $db->query("SELECT COUNT(*) FROM historial_estado WHERE id_solicitud=$id AND id_estado_nuevo=(SELECT id_estado FROM estado_solicitud WHERE nombre='Cancelada')")->fetchColumn());
});

Marco::caso('PF-14', ['RF-033'], 'Cancelación: motivo obligatorio; el cliente cancela solo lo registrado; la administración, hasta la ejecución', function () use ($adm, $elena, $t1, $cElena, $uElena, $dia, $empT1, $val) {
    $db = $GLOBALS['db'];
    $a = solicitar($elena, $cElena, $uElena, [POZO], $dia(6));
    $elena->post("/solicitudes/$a/cancelar", ['observacion' => '']); Marco::igual('Registrada', estadoDe($db, $a), 'sin motivo no se cancela');
    $elena->post("/solicitudes/$a/cancelar", ['observacion' => 'abc']); Marco::igual('Registrada', estadoDe($db, $a), 'motivo demasiado corto');
    $elena->post("/solicitudes/$a/cancelar", ['observacion' => 'Cambié de fecha']); Marco::igual('Cancelada', estadoDe($db, $a));
    Marco::contiene((string) $val('SELECT observacion FROM historial_estado WHERE id_solicitud=? ORDER BY id_historial DESC LIMIT 1', [$a]), 'Cambié de fecha');
    $b = solicitar($adm, $cElena, $uElena, [POZO], $dia(6));
    $adm->post("/solicitudes/$b/asignar", ['id_tecnico' => $empT1, 'fecha_programada' => $dia(6)]); $t1->post("/solicitudes/$b/iniciar");
    $adm->post("/solicitudes/$b/cancelar", ['observacion' => 'Cliente no estaba en el sitio']); Marco::igual('Cancelada', estadoDe($db, $b));
});

Marco::caso('PF-15', ['RF-039', 'RF-040'], 'El técnico ve solo sus servicios y, antes de salir, la dirección, la referencia, el contacto, el sistema y su capacidad', function () use ($adm, $elena, $t1, $t2, $cElena, $uElena, $dia, $empT1, $empT2, $val) {
    $id = solicitar($elena, $cElena, $uElena, [POZO], $dia(2));
    $adm->post("/solicitudes/$id/asignar", ['id_tecnico' => $empT1, 'fecha_programada' => $dia(2)]);
    $num = (string) $val('SELECT numero FROM solicitud WHERE id_solicitud=?', [$id]);
    Marco::contiene($t1->get('/solicitudes')['cuerpo'], $num); Marco::noContiene($t2->get('/solicitudes')['cuerpo'], $num, 'el otro técnico no la ve en su lista');
    Marco::igual(403, $t2->get("/solicitudes/$id")['codigo'], 'ni por la dirección directa');
    $p = $t1->get("/solicitudes/$id")['cuerpo'];
    foreach (['Elena Vargas Soto', 'Vereda La Palma', 'Portón verde', 'Persona de Prueba', '3005550101', 'Pozo séptico', '4,5 m³'] as $dato) { Marco::contiene($p, $dato, 'el técnico debe ver'); }
    Marco::contiene($t1->get('/')['cuerpo'], 'Mis servicios', 'el inicio del técnico');
});

Marco::caso('PF-16', ['RF-041', 'RF-042', 'RF-043', 'RF-044', 'RNF-08'], 'Reporte del técnico: validaciones (horas, cantidad, disposición con residuos) y cierre atómico', function () use ($adm, $elena, $t1, $cElena, $uElena, $dia, $empT1, $val) {
    $db = $GLOBALS['db'];
    $id = solicitar($elena, $cElena, $uElena, [POZO], $dia(1));
    $adm->post("/solicitudes/$id/asignar", ['id_tecnico' => $empT1, 'fecha_programada' => $dia(1)]); $t1->post("/solicitudes/$id/iniciar");
    $malos = ['hora fin anterior' => ['hora_inicio' => '10:00', 'hora_fin' => '09:00'], 'hora inválida' => ['hora_inicio' => '25:00'], 'fecha futura' => ['fecha_ejecucion' => $dia(5)],
        'sin quien recibe' => ['recibido_por' => ''], 'sin documento' => ['documento_recibe' => ''], 'cantidad cero' => ['cant' => ['0']], 'cantidad texto' => ['cant' => ['mucho']],
        'unidad inválida' => ['uni' => ['galones']], 'residuos sin disposición' => ['disp_sitio' => [''], 'disp_control' => [''], 'disp_fecha' => [''], 'disp_tipo' => [''], 'disp_cant' => ['']],
        'sin n.º de control' => ['disp_control' => ['']], 'disposición sin fecha' => ['disp_fecha' => ['']], 'disposición sin cantidad' => ['disp_cant' => ['']]];
    foreach ($malos as $nombre => $cambio) {
        $r = $t1->post("/solicitudes/$id/reporte", reporteOk(0, $cambio));
        Marco::igual(302, $r['codigo'], $nombre); Marco::contiene((string) $r['ubicacion'], "/solicitudes/$id/reporte", "«{$nombre}» vuelve al reporte");
        Marco::igual('En ejecución', estadoDe($db, $id), "«{$nombre}» no debe finalizar");
        Marco::igual(0, (int) $val('SELECT COUNT(*) FROM reporte_servicio WHERE id_solicitud=?', [$id]), "«{$nombre}» no debe dejar reporte parcial");
    }
    $r = $t1->post("/solicitudes/$id/reporte", reporteOk()); Marco::igual("/solicitudes/$id", $r['ubicacion']);
    Marco::igual('Finalizada', estadoDe($db, $id));
    Marco::igual(1, (int) $val('SELECT COUNT(*) FROM reporte_servicio WHERE id_solicitud=?', [$id])); Marco::igual(1, (int) $val('SELECT COUNT(*) FROM disposicion_final d JOIN reporte_servicio r ON r.id_reporte=d.id_reporte WHERE r.id_solicitud=?', [$id]));
    Marco::igual('ABC123', $val('SELECT placa FROM reporte_servicio WHERE id_solicitud=?', [$id]), 'la placa se normaliza a mayúsculas');
    Marco::contiene((string) $t1->post("/solicitudes/$id/reporte", reporteOk())['ubicacion'], "/solicitudes/$id", 'un segundo reporte no se acepta');
    Marco::igual(1, (int) $val('SELECT COUNT(*) FROM reporte_servicio WHERE id_solicitud=?', [$id]));
});

Marco::caso('PF-17', ['RF-045', 'RF-046', 'RF-047'], 'Constancia en PDF: se genera al finalizar, contiene los datos del servicio y su código, y solo la descargan quienes tienen acceso', function () use ($adm, $elena, $jorge, $t1, $t2, $cElena, $uElena, $dia, $empT1, $val) {
    $id = solicitar($elena, $cElena, $uElena, [POZO], $dia(1));
    Marco::igual(404, $elena->get("/solicitudes/$id/constancia.pdf")['codigo'], 'sin finalizar no hay constancia');
    $adm->post("/solicitudes/$id/asignar", ['id_tecnico' => $empT1, 'fecha_programada' => $dia(1)]); $t1->post("/solicitudes/$id/iniciar");
    Marco::igual(404, $t1->get("/solicitudes/$id/constancia.pdf")['codigo'], 'en ejecución tampoco');
    $t1->post("/solicitudes/$id/reporte", reporteOk(0, ['recibido_por' => 'Elena Vargas', 'observaciones' => 'Sin novedad']));
    $codigo = (string) $val('SELECT codigo_verificacion FROM reporte_servicio WHERE id_solicitud=?', [$id]);
    Marco::verdad(preg_match('/^[0-9A-F]{12}$/', $codigo) === 1, 'código de verificación de 12 caracteres');
    foreach ([[$elena, 'cliente'], [$adm, 'administrador'], [$t1, 'técnico asignado']] as [$actor, $quien]) {
        $r = $actor->get("/solicitudes/$id/constancia.pdf");
        Marco::igual(200, $r['codigo'], "descarga como $quien"); Marco::contiene($r['cabeceras'], 'application/pdf');
        Marco::verdad(str_starts_with($r['cuerpo'], '%PDF-'), 'es un PDF'); Marco::contiene($r['cabeceras'], 'no-store', 'no se guarda en cachés');
    }
    $f = tempnam(sys_get_temp_dir(), 'c'); file_put_contents($f, $elena->get("/solicitudes/$id/constancia.pdf")['cuerpo']);
    $txt = (string) shell_exec('pdftotext -layout ' . escapeshellarg($f) . ' - 2>&1'); unlink($f);
    $num = (string) $val('SELECT numero FROM solicitud WHERE id_solicitud=?', [$id]);
    foreach ([$num, $codigo, 'Elena Vargas Soto', 'Vereda La Palma', 'Mantenimiento de pozo séptico', '4,5 m³', 'Planta de pruebas', 'CD-1', 'Elena Vargas', 'Sin novedad', 'Finalizada'] as $dato) { Marco::contiene($txt, $dato, 'la constancia debe traer'); }
    Marco::igual(403, $jorge->get("/solicitudes/$id/constancia.pdf")['codigo'], 'otro cliente'); Marco::igual(403, $GLOBALS['t2']->get("/solicitudes/$id/constancia.pdf")['codigo'], 'otro técnico');
    Marco::contiene((string) (new Navegador($GLOBALS['BASE']))->get("/solicitudes/$id/constancia.pdf")['ubicacion'], '/login', 'anónimo');
});

Marco::caso('PF-18', ['RF-030', 'RF-031', 'RF-032'], 'Listados: el cliente ve solo lo suyo; la administración filtra por estado, técnico, fechas y texto; el tablero coincide con la base de datos', function () use ($adm, $elena, $jorge, $t1, $cElena, $cJorge, $empT1, $q, $val) {
    $mias = $q('SELECT numero FROM solicitud WHERE id_cliente=?', [$cElena]);
    $p = $elena->get('/solicitudes')['cuerpo'];
    foreach (array_slice($mias, 0, 5) as $m) { Marco::contiene($p, $m['numero']); }
    $ajenas = $q('SELECT numero FROM solicitud WHERE id_cliente=? LIMIT 5', [$cJorge]);
    foreach ($ajenas as $a) { Marco::noContiene($p, $a['numero'], 'el cliente no debe ver solicitudes ajenas'); }
    $est = (int) $val("SELECT id_estado FROM estado_solicitud WHERE nombre='Finalizada'");
    $fin = $q('SELECT numero FROM solicitud WHERE id_estado=?', [$est]); $otras = $q('SELECT numero FROM solicitud WHERE id_estado<>? LIMIT 3', [$est]);
    $p = $adm->get("/solicitudes?estado=$est")['cuerpo'];
    Marco::contiene($p, $fin[0]['numero']); foreach ($otras as $o) { Marco::noContiene($p, $o['numero'], 'filtro por estado'); }
    $delT = $q('SELECT numero FROM solicitud WHERE id_tecnico=? LIMIT 1', [$empT1]); $p = $adm->get("/solicitudes?tecnico=$empT1")['cuerpo']; Marco::contiene($p, $delT[0]['numero']);
    $una = $q('SELECT numero, fecha_preferida FROM solicitud ORDER BY id_solicitud LIMIT 1')[0];
    $p = $adm->get('/solicitudes?desde=' . $una['fecha_preferida'] . '&hasta=' . $una['fecha_preferida'])['cuerpo']; Marco::contiene($p, $una['numero'], 'rango de fechas');
    Marco::contiene($adm->get('/solicitudes?q=' . urlencode($una['numero']))['cuerpo'], $una['numero'], 'búsqueda por número');
    Marco::contiene($adm->get('/solicitudes?q=Vargas')['cuerpo'], 'Elena', 'búsqueda por cliente');
    $inicio = $adm->get('/')['cuerpo'];
    foreach ($q('SELECT es.nombre, COUNT(s.id_solicitud) n FROM estado_solicitud es LEFT JOIN solicitud s ON s.id_estado=es.id_estado GROUP BY es.id_estado ORDER BY es.orden') as $f) {
        Marco::contiene($inicio, '<b>' . $f['n'] . '</b><span>' . $f['nombre'] . '</span>', 'el tablero de administración debe coincidir con la base de datos');
    }
    $tec = $t1->get('/')['cuerpo'];
    $mios = $q('SELECT es.nombre, COUNT(*) n FROM solicitud s JOIN estado_solicitud es ON es.id_estado=s.id_estado WHERE s.id_tecnico=? GROUP BY es.nombre', [$empT1]);
    foreach ($mios as $f) { Marco::contiene($tec, '<b>' . $f['n'] . '</b><span>' . $f['nombre'] . '</span>', 'el tablero del técnico cuenta solo sus servicios'); }
    Marco::noContiene($tec, '<span>Registrada</span>', 'el técnico no ve el estado Registrada');
    $pag = $adm->get('/solicitudes?pagina=2')['cuerpo']; Marco::contiene($pag, 'S-' . date('Y'), 'la paginación entrega la segunda página');
});

Marco::caso('PF-19', ['RF-016'], 'Historial del cliente: lista sus servicios y la fecha del último finalizado', function () use ($adm, $cElena, $val) {
    $p = $adm->get("/clientes/$cElena")['cuerpo'];
    $ult = (string) $val('SELECT MAX(r.fecha_ejecucion) FROM reporte_servicio r JOIN solicitud s ON s.id_solicitud=r.id_solicitud WHERE s.id_cliente=?', [$cElena]);
    Marco::contiene($p, fecha_es($ult), 'fecha del último servicio');
    $h = $adm->get("/clientes/$cElena/historial")['cuerpo'];
    foreach ($GLOBALS['q']('SELECT numero FROM solicitud WHERE id_cliente=?', [$cElena]) as $s) { Marco::contiene($h, $s['numero']); }
    Marco::contiene($h, 'Constancia PDF', 'enlace a la constancia de los finalizados');
});

Marco::caso('PF-20', ['RF-037', 'RF-038'], 'Historial de estados: la solicitud finalizada muestra las 4 etapas en orden, con quién y cuándo', function () use ($adm, $elena, $jorge, $cElena, $uElena, $t1, $dia, $empT1, $val) {
    $id = solicitar($elena, $cElena, $uElena, [POZO], $dia(1));
    $adm->post("/solicitudes/$id/asignar", ['id_tecnico' => $empT1, 'fecha_programada' => $dia(1)]); $t1->post("/solicitudes/$id/iniciar"); $t1->post("/solicitudes/$id/reporte", reporteOk());
    $filas = $GLOBALS['q']('SELECT en.nombre e, h.id_usuario, h.fecha FROM historial_estado h JOIN estado_solicitud en ON en.id_estado=h.id_estado_nuevo WHERE h.id_solicitud=? ORDER BY h.id_historial', [$id]);
    Marco::igual(['Registrada', 'Asignada', 'En ejecución', 'Finalizada'], array_column($filas, 'e'));
    foreach ($filas as $f) { Marco::verdad($f['id_usuario'] !== null && $f['fecha'] !== null, 'cada cambio guarda usuario y fecha'); }
    $p = $elena->get("/solicitudes/$id")['cuerpo']; $pos = -1;
    foreach (['Registrada', 'Asignada', 'En ejecución', 'Finalizada'] as $e) { $x = strpos($p, "<b>$e</b>"); Marco::verdad($x !== false && $x > $pos, "etapa $e en orden"); $pos = $x; }
    Marco::igual(403, $jorge->get("/solicitudes/$id")['codigo']);
});

Marco::caso('PF-21', ['RNF-05', 'RNF-06'], 'Marca de la empresa: el logo real, el ícono y los datos de contacto aparecen en el acceso y en el panel; los archivos de imagen se sirven bien y el logo conserva su transparencia', function () use ($BASE, $adm, $elena, $t1) {
    $login = (new Navegador($BASE))->get('/login');
    $h = $login['cuerpo'];
    foreach (['/assets/img/logo-blanco.png?v=', 'alt="Green Mantenimiento · Soluciones Ambientales"', 'rel="icon" href="/favicon.ico"', 'rel="apple-touch-icon"', 'name="theme-color"'] as $x) { Marco::contiene($h, $x, 'el acceso debe traer'); }
    Marco::contiene($h, '· Green Mantenimientos</title>', 'el título lleva el nombre de la empresa'); Marco::noContiene($h, 'Green Solicitudes', 'ya no aparece el nombre provisional');
    foreach (['604 444 13 97', '317 363 35 52', 'Copacabana - Antioquia', 'https://wa.me/573173633552', 'tel:+576044441397'] as $x) { Marco::contiene($h, $x, 'datos de contacto en el acceso'); }
    Marco::contiene($h, 'data-ver-clave="clave"', 'botón para mostrar la contraseña'); Marco::contiene($h, 'type="password"', 'la contraseña sigue oculta por defecto');
    $est = new Navegador($BASE);
    foreach (['/assets/img/logo-blanco.png' => 'image/png', '/assets/img/logo-verde.png' => 'image/png', '/assets/img/emblema-blanco.png' => 'image/png', '/assets/img/apple-touch-icon.png' => 'image/png', '/assets/img/icon-192.png' => 'image/png', '/favicon.ico' => 'image/'] as $ruta => $tipo) {
        $r = $est->get($ruta); Marco::igual(200, $r['codigo'], $ruta); Marco::contiene(strtolower($r['cabeceras']), $tipo, "tipo de $ruta");
    }
    $png = $est->get('/assets/img/logo-blanco.png')['cuerpo'];
    Marco::igual("\x89PNG", substr($png, 0, 4), 'es un PNG'); Marco::igual(6, ord($png[25]), 'color RGBA: el logo tiene fondo transparente');
    Marco::igual(720, unpack('N', substr($png, 16, 4))[1], 'ancho del logo');
    foreach ([[$adm, 'administración'], [$elena, 'cliente'], [$t1, 'técnico']] as [$actor, $quien]) {
        $p = $actor->get('/')['cuerpo'];
        Marco::contiene($p, '<img src="/assets/img/logo-blanco.png?v=', "logo en la barra lateral ($quien)"); Marco::contiene($p, '· Green Mantenimientos</title>', "título ($quien)"); Marco::contiene($p, 'class="avatar"', "círculo del usuario ($quien)");
    }
    Marco::contiene($elena->get('/')['cuerpo'], '¿Necesita ayuda?', 'el cliente ve cómo contactar a la empresa');
    Marco::noContiene($adm->get('/')['cuerpo'], '¿Necesita ayuda?', 'el personal no necesita ese recuadro');
});
Marco::caso('PF-22', ['RF-030', 'RF-032', 'RNF-05'], 'Tablero de inicio: gráfico por estado que cuadra con la base, agenda de próximos servicios ordenada y limitada al alcance de cada rol, y aviso de solicitudes sin técnico', function () use ($adm, $elena, $t1, $q, $val, $empT1, $cElena) {
    $agenda = function (string $html): array { preg_match('#<ul class="agenda">(.*?)</ul>#s', $html, $m); preg_match_all('#href="/solicitudes/(\d+)"#', $m[1] ?? '', $ids); return array_map('intval', $ids[1]); };
    $esperada = function (string $extra = '', array $p = []) use ($q): array {
        return array_map('intval', array_column($q("SELECT s.id_solicitud FROM solicitud s JOIN estado_solicitud es ON es.id_estado=s.id_estado WHERE es.nombre IN ('Asignada','En ejecución') AND s.fecha_programada IS NOT NULL $extra ORDER BY s.fecha_programada, s.id_solicitud LIMIT 5", $p), 'id_solicitud'));
    };
    $inicio = $adm->get('/')['cuerpo'];
    $e = $esperada(); Marco::verdad(count($e) > 0, 'los datos de prueba tienen servicios por atender');
    Marco::igual($e, $agenda($inicio), 'agenda de la administración: los cinco primeros por fecha programada');
    Marco::contiene($inicio, '<h2>Agenda de servicios</h2>');
    // gráfico: un arco por cada estado con solicitudes, total al centro y leyenda con el porcentaje
    $filas = $q('SELECT es.nombre, COUNT(s.id_solicitud) n FROM estado_solicitud es LEFT JOIN solicitud s ON s.id_estado=es.id_estado GROUP BY es.id_estado ORDER BY es.orden');
    $total = array_sum(array_column($filas, 'n'));
    Marco::contiene($inicio, '<text class="dn-n" x="21" y="21.6" text-anchor="middle">' . $total . '</text>', 'total al centro del gráfico');
    Marco::igual(count(array_filter($filas, fn ($f) => (int) $f['n'] > 0)), substr_count($inicio, '<circle class="dn st-'), 'un arco por estado con solicitudes');
    foreach ($filas as $f) { Marco::contiene($inicio, '<b>' . $f['n'] . '</b><small>' . (int) round($f['n'] / $total * 100) . '%</small>', 'leyenda de ' . $f['nombre']); }
    // aviso para la administración
    $reg = (int) $val("SELECT COUNT(*) FROM solicitud s JOIN estado_solicitud es ON es.id_estado=s.id_estado WHERE es.nombre='Registrada'");
    if ($reg > 0) { Marco::contiene($inicio, 'class="aviso-accion"'); Marco::contiene($inicio, $reg . ($reg === 1 ? ' solicitud espera técnico.' : ' solicitudes esperan técnico.')); }
    else { Marco::noContiene($inicio, 'aviso-accion'); }
    // técnico y cliente: solo lo suyo
    $pt = $t1->get('/')['cuerpo']; Marco::igual($esperada('AND s.id_tecnico = ?', [$empT1]), $agenda($pt), 'agenda del técnico'); Marco::noContiene($pt, 'aviso-accion', 'el técnico no ve el aviso');
    $pe = $elena->get('/')['cuerpo']; Marco::igual($esperada('AND s.id_cliente = ?', [$cElena]), $agenda($pe), 'agenda del cliente'); Marco::contiene($pe, '<h2>Próximos servicios</h2>'); Marco::noContiene($pe, 'aviso-accion');
    Marco::verdad(preg_match('/(Buenos días|Buenas tardes|Buenas noches), Elena/', $pe) === 1, 'saludo con el nombre'); Marco::verdad(preg_match('/<span class="fecha-hoy">\w+ \d+ de \w+ de \d{4}<\/span>/u', $pe) === 1, 'fecha de hoy en español');
    // cada servicio de la agenda indica cuándo es
    Marco::verdad(preg_match('/class="rel [a-z]*">(Hoy|Mañana|En \d+ días|Atrasado \d+ días?)</', $inicio) === 1, 'etiqueta de días restantes');
});
Marco::caso('PF-23', ['RF-036', 'RF-037', 'RNF-05'], 'Detalle de la solicitud: barra de avance según el estado (incluida la cancelación) y botones de llamar, WhatsApp y cómo llegar solo para el personal', function () use ($adm, $t1, $elena, $q, $empT1, $cElena, $uElena, $dia) {
    $id = solicitar($adm, $cElena, $uElena, [POZO], $dia(3), ['contacto_telefono' => '3005550101']);
    $paso = fn (string $clase, string $n, string $nombre): string => '<li class="' . $clase . '"' . ($clase === 'actual' ? ' aria-current="step"' : '') . '><span class="n">' . $n . '</span><span class="t">' . $nombre . '</span></li>';
    $p = $adm->get("/solicitudes/$id")['cuerpo'];
    Marco::contiene($p, '<ol class="stepper" aria-label="Avance de la solicitud">'); Marco::contiene($p, $paso('actual', '1', 'Registrada')); Marco::contiene($p, '<span class="t">Finalizada</span>');
    $adm->post("/solicitudes/$id/asignar", ['id_tecnico' => $empT1, 'fecha_programada' => $dia(2)]);
    foreach ([[$adm, 'administración'], [$t1, 'técnico asignado']] as [$actor, $quien]) {
        $p = $actor->get("/solicitudes/$id")['cuerpo'];
        Marco::contiene($p, $paso('hecho', '✓', 'Registrada'), "paso cumplido ($quien)"); Marco::contiene($p, $paso('actual', '2', 'Asignada'), "paso actual ($quien)");
        foreach (['class="acciones-sitio"', 'href="tel:+573005550101"', 'href="https://wa.me/573005550101?text=', 'target="_blank" rel="noopener">Cómo llegar', 'https://www.google.com/maps/search/?api=1&amp;query='] as $x) { Marco::contiene($p, $x, "botones de contacto ($quien)"); }
        Marco::contiene($p, 'data-imprimir', "botón imprimir ($quien)");
    }
    $pe = $elena->get("/solicitudes/$id")['cuerpo'];
    Marco::contiene($pe, $paso('actual', '2', 'Asignada'), 'el cliente también ve el avance'); Marco::noContiene($pe, 'acciones-sitio', 'el cliente no ve los botones de contacto del sitio');
    // cancelada: se marca hasta donde llegó y se añade el paso «Cancelada»
    $adm->post("/solicitudes/$id/cancelar", ['observacion' => 'Prueba de cancelación']);
    $p = $adm->get("/solicitudes/$id")['cuerpo'];
    Marco::contiene($p, '<ol class="stepper cancelado"'); Marco::contiene($p, '<li class="cancel" aria-current="step"><span class="n">✕</span><span class="t">Cancelada</span></li>'); Marco::contiene($p, $paso('hecho', '✓', 'Asignada'), 'hasta donde llegó antes de cancelar');
    // finalizada: los cuatro pasos cumplidos
    $fin = (int) $q("SELECT s.id_solicitud FROM solicitud s JOIN estado_solicitud es ON es.id_estado=s.id_estado WHERE es.nombre='Finalizada' ORDER BY s.id_solicitud LIMIT 1")[0]['id_solicitud'];
    $p = $adm->get("/solicitudes/$fin")['cuerpo'];
    Marco::igual(4, substr_count($p, '<li class="hecho">'), 'cuatro pasos cumplidos'); Marco::noContiene($p, 'class="actual"'); Marco::contiene($p, $paso('hecho', '✓', 'Finalizada'));
});

Marco::caso('PF-24', ['RF-023', 'RF-026', 'RNF-05'], 'Catálogo de servicios: la empresa ofrece solo cuatro (pozo séptico, trampa de grasa, tanques de agua potable e instalaciones); el formulario los muestra como tarjetas y no ofrece otros', function () use ($elena, $adm, $q, $val) {
    $esperados = ['Mantenimiento de pozo séptico', 'Mantenimiento de trampa de grasa', 'Mantenimiento de tanques de agua potable', 'Instalaciones de pozos y trampas'];
    Marco::igual($esperados, array_column($q('SELECT nombre FROM tipo_servicio ORDER BY id_tipo_servicio'), 'nombre'), 'catálogo de servicios');
    Marco::igual(['Pozo séptico', 'Trampa de grasa', 'Tanque de agua potable'], array_column($q('SELECT nombre FROM tipo_sistema ORDER BY id_tipo_sistema'), 'nombre'), 'tipos de sistema de las sedes');
    Marco::igual(NULL, $val('SELECT id_tipo_sistema FROM tipo_servicio WHERE nombre=?', ['Instalaciones de pozos y trampas']), 'instalar no exige un sistema ya registrado');
    foreach ([$elena, $adm] as $actor) {
        $f = $actor->get($actor === $adm ? '/solicitudes/nueva?cliente=' . (int) $val("SELECT id_cliente FROM usuario WHERE correo='elena.vargas@demo.test'") : '/solicitudes/nueva')['cuerpo'];
        Marco::igual(4, substr_count($f, 'class="servicio-op"'), 'cuatro tarjetas de servicio');
        foreach ($esperados as $n) { Marco::contiene($f, '<b>' . $n . '</b>', 'el formulario ofrece ' . $n); }
        foreach (['Destaponamiento', 'Otro servicio', 'Evacuación de pozo', 'Limpieza de trampa', 'Lavado de tanque'] as $viejo) { Marco::noContiene($f, $viejo, 'ya no existe ' . $viejo); }
        Marco::contiene($f, 'name="servicios[]"', 'se pueden elegir varios');
    }
    // un servicio fuera del catálogo se rechaza
    $antes = (int) $val('SELECT COUNT(*) FROM solicitud');
    $uE = (int) $val('SELECT id_ubicacion FROM ubicacion WHERE id_cliente=(SELECT id_cliente FROM usuario WHERE correo=?) ORDER BY 1 LIMIT 1', ['elena.vargas@demo.test']);
    $r = $elena->post('/solicitudes', ['id_ubicacion' => $uE, 'servicios' => [5], 'fecha_preferida' => date('Y-m-d', strtotime('+3 days')), 'franja' => 'tarde', 'contacto_nombre' => 'Elena', 'contacto_telefono' => '3005550101']);
    Marco::contiene((string) $r['ubicacion'], '/solicitudes/nueva', 'servicio inexistente'); Marco::igual($antes, (int) $val('SELECT COUNT(*) FROM solicitud'), 'no se crea nada');
});

Marco::caso('PF-25', ['RF-017', 'RF-018', 'RF-019', 'RNF-05'], 'Capacidad de los sistemas en m³ o en litros: se acepta desde 100 L, se rechaza menos, y se muestra en la unidad registrada', function () use ($adm, $cElena, $val, $q) {
    $muni = (int) $val("SELECT id_municipio FROM municipio WHERE nombre='Copacabana'");
    $base = ['alias' => 'Sede Capacidades', 'direccion' => 'Calle 50 # 50-20 local 3', 'id_municipio' => $muni, 'referencia' => '', 'contacto_nombre' => 'Rosa Prueba', 'contacto_telefono' => '3005550144',
        'sis_tipo' => [(string) TRAMPA, (string) POZO, ''], 'sis_cant' => ['1', '1', '1'], 'sis_desc' => ['', '', '']];
    $sedes = fn () => (int) $val("SELECT COUNT(*) FROM ubicacion WHERE alias='Sede Capacidades'");
    $limpiar = function () use ($q) {
        $q("DELETE FROM sistema WHERE id_ubicacion IN (SELECT id_ubicacion FROM ubicacion WHERE alias='Sede Capacidades')");
        $q("DELETE FROM ubicacion WHERE alias='Sede Capacidades'");
    };
    Marco::igual('m3', $val("SELECT unidad_sugerida FROM tipo_servicio WHERE nombre='Mantenimiento de trampa de grasa'"), 'las trampas de grasa se miden en m³ como los pozos');
    $malos = [['80', 'L', 'menos de 100 litros'], ['99', 'L', '99 litros'], ['0.05', 'm3', '0,05 m³ son 50 litros'], ['0', 'm3', 'cero'], ['12,5', 'L', 'litros con decimales'], ['abc', 'm3', 'texto']];
    foreach ($malos as [$cap, $uni, $que]) {
        $r = $adm->post("/clientes/$cElena/ubicaciones", array_merge($base, ['sis_cap' => [$cap, '', ''], 'sis_cap_uni' => [$uni, 'm3', 'm3']]));
        Marco::contiene((string) $r['ubicacion'], '/ubicaciones/nueva', 'se rechaza: ' . $que);
    }
    Marco::igual(0, $sedes(), 'ninguna sede con capacidad inválida quedó guardada');
    // una unidad que no existe se trata como m³ (nunca se guarda un valor raro)
    $adm->post("/clientes/$cElena/ubicaciones", array_merge($base, ['sis_cap' => ['5', '', ''], 'sis_cap_uni' => ['galones', 'm3', 'm3']]));
    Marco::igual('m3', $val("SELECT s.capacidad_unidad FROM sistema s JOIN ubicacion b ON b.id_ubicacion=s.id_ubicacion WHERE b.alias='Sede Capacidades' ORDER BY s.id_sistema LIMIT 1"), 'unidad desconocida → m³');
    $limpiar();
    // 150 L en una trampa pequeña y 6 m³ en un pozo
    $adm->post("/clientes/$cElena/ubicaciones", array_merge($base, ['sis_cap' => ['150', '6', ''], 'sis_cap_uni' => ['L', 'm3', 'm3']]));
    Marco::igual(1, $sedes(), 'la sede válida se guarda');
    $f = $q("SELECT s.capacidad_m3 AS c, s.capacidad_unidad AS u FROM sistema s JOIN ubicacion b ON b.id_ubicacion=s.id_ubicacion WHERE b.alias='Sede Capacidades' ORDER BY s.id_sistema");
    Marco::igual(0.15, (float) $f[0]['c'], '150 L se guardan como 0,15 m³'); Marco::igual('L', $f[0]['u']);
    Marco::igual(6.0, (float) $f[1]['c'], '6 m³'); Marco::igual('m3', $f[1]['u']);
    $p = $adm->get("/clientes/$cElena")['cuerpo'];
    Marco::contiene($p, '150 L', 'se ve en litros, como se registró'); Marco::contiene($p, '6 m³', 'se ve en m³, como se registró');
    $limpiar();
    // exactamente 100 L (o 0,1 m³) es el mínimo permitido
    $adm->post("/clientes/$cElena/ubicaciones", array_merge($base, ['sis_cap' => ['100', '0,1', ''], 'sis_cap_uni' => ['L', 'm3', 'm3']]));
    Marco::igual(1, $sedes(), '100 L y 0,1 m³ son válidos');
    $limpiar();
});

Marco::caso('PF-26', ['RNF-05', 'RNF-06'], 'Apariencia: modo claro y modo oscuro con selector en el acceso y en el panel; los colores son suaves (ni negro ni blanco puros) en los dos modos', function () use ($BASE, $adm, $elena, $t1) {
    $est = new Navegador($BASE);
    $login = $est->get('/login')['cuerpo'];
    Marco::contiene($login, '/assets/tema.js?v=', 'el acceso carga el script del tema'); Marco::contiene($login, 'data-set-tema="claro"', 'botón de modo claro'); Marco::contiene($login, 'data-set-tema="oscuro"', 'botón de modo oscuro');
    foreach ([[$adm, 'administración'], [$elena, 'cliente'], [$t1, 'técnico']] as [$actor, $quien]) {
        $p = $actor->get('/')['cuerpo'];
        Marco::contiene($p, '/assets/tema.js?v=', "script del tema ($quien)"); Marco::contiene($p, 'class="tema-sel"', "selector de apariencia ($quien)");
        Marco::contiene($p, 'data-set-tema="oscuro"', "botón de modo oscuro ($quien)");
    }
    $js = $est->get('/assets/tema.js'); Marco::igual(200, $js['codigo']); Marco::contiene($js['cuerpo'], "setAttribute('data-tema'", 'el script aplica el tema'); Marco::contiene($js['cuerpo'], 'localStorage', 'recuerda la elección');
    $css = $est->get('/assets/app.css')['cuerpo'];
    Marco::contiene($css, ':root[data-tema=oscuro]', 'el CSS define el modo oscuro'); Marco::contiene($css, 'color-scheme:dark', 'los controles nativos también se oscurecen');
    // los colores de fondo, tarjetas, campos y barra lateral no son negro ni blanco puros en ningún modo
    preg_match('/:root\{(.*?)\n\}/s', $css, $claro); preg_match('/:root\[data-tema=oscuro\]\{(.*?)\n\}/s', $css, $oscuro);
    Marco::verdad(!empty($claro[1]) && !empty($oscuro[1]), 'se encontraron los dos bloques de colores');
    foreach (['claro' => $claro[1], 'oscuro' => $oscuro[1]] as $modo => $bloque) {
        foreach (['--fondo', '--superficie', '--campo', '--lado'] as $v) {
            Marco::verdad(preg_match('/' . preg_quote($v, '/') . ':#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})/i', $bloque, $m) === 1, "$v definido en modo $modo");
            foreach ([1, 2, 3] as $i) { $c = hexdec($m[$i]); Marco::verdad($c >= 0x12 && $c <= 0xfc, "$v en modo $modo no es negro ni blanco puro (#{$m[1]}{$m[2]}{$m[3]})"); }
        }
    }
    Marco::noContiene($css, 'background:#fff', 'ningún fondo fijo en blanco que ignore el modo oscuro');
});

echo "\nPruebas de integración\n";
Marco::$tipo = 'integración';

Marco::caso('PI-01', ['RF-001', 'RF-017', 'RF-018', 'RF-023', 'RF-027', 'RF-034', 'RF-036', 'RF-037', 'RF-041', 'RF-042', 'RF-043', 'RF-044', 'RF-046', 'RF-047'],
    'Flujo completo: el cliente se registra, crea su sede y solicita; la administración asigna; el técnico ejecuta y reporta; el cliente descarga la constancia', function () use ($BASE, $adm, $t2, $empT2, $dia, $val, $q) {
    $n = new Navegador($BASE);
    $n->post('/registro', ['tipo_cliente' => 'residencial', 'tipo_documento' => 'CC', 'documento' => '7770001', 'nombres' => 'Beatriz', 'apellidos' => 'Flujo Completo', 'telefono' => '3005557001',
        'correo' => 'beatriz.flujo@demo.test', 'clave' => 'Segura2026', 'clave2' => 'Segura2026', 'autoriza_datos' => '1']);
    Marco::igual(302, $n->entrar('beatriz.flujo@demo.test', 'Segura2026')['codigo']);
    $n->get('/'); Marco::contiene($n->get('/solicitudes/nueva')['ubicacion'] ?? '', '/mis-direcciones/nueva', 'sin sede, se la lleva a registrarla');
    $muni = (int) $val("SELECT id_municipio FROM municipio WHERE nombre='Sabaneta'");
    $n->post('/mis-direcciones', ['alias' => 'Casa', 'direccion' => 'Calle 77 Sur # 43-20', 'id_municipio' => $muni, 'referencia' => 'Frente a la iglesia', 'contacto_nombre' => 'Beatriz Flujo', 'contacto_telefono' => '3005557001',
        'sis_tipo' => [(string) POZO, (string) TRAMPA], 'sis_cant' => ['1', '1'], 'sis_cap' => ['5', '0.6'], 'sis_desc' => ['', '']]);
    $idCli = (int) $val("SELECT id_cliente FROM cliente WHERE documento='7770001'"); $idUb = (int) $val('SELECT id_ubicacion FROM ubicacion WHERE id_cliente=?', [$idCli]);
    $id = solicitar($n, $idCli, $idUb, [POZO, TRAMPA], $dia(2));
    $num = (string) $val('SELECT numero FROM solicitud WHERE id_solicitud=?', [$id]);
    Marco::igual(2, (int) $val('SELECT COUNT(*) FROM solicitud_item WHERE id_solicitud=?', [$id]), 'dos servicios en la misma solicitud');
    Marco::igual(2, (int) $val('SELECT COUNT(*) FROM solicitud_item WHERE id_solicitud=? AND id_sistema IS NOT NULL', [$id]), 'cada servicio queda ligado al sistema de la sede');
    Marco::contiene($adm->get('/')['cuerpo'], $num, 'la administración la ve en su tablero');
    $adm->post("/solicitudes/$id/asignar", ['id_tecnico' => $empT2, 'fecha_programada' => $dia(2)]);
    Marco::contiene($n->get("/solicitudes/$id")['cuerpo'], 'Asignada', 'el cliente ve el cambio sin llamar');
    Marco::contiene($t2->get("/solicitudes/$id")['cuerpo'], 'Calle 77 Sur # 43-20', 'el técnico ve la dirección');
    $t2->post("/solicitudes/$id/iniciar");
    $rep = reporteOk(0, ['cant' => ['5', '1.5'], 'uni' => ['m3', 'm3'], 'detalle' => ['', ''], 'disp_cant' => ['5'], 'recibido_por' => 'Beatriz Flujo']);
    Marco::igual("/solicitudes/$id", $t2->post("/solicitudes/$id/reporte", $rep)['ubicacion']);
    $pag = $n->get("/solicitudes/$id")['cuerpo']; Marco::contiene($pag, 'Finalizada'); Marco::contiene($pag, 'Descargar constancia PDF');
    $pdf = $n->get("/solicitudes/$id/constancia.pdf"); Marco::igual(200, $pdf['codigo']); Marco::verdad(str_starts_with($pdf['cuerpo'], '%PDF-'), 'PDF válido');
    $hist = $q('SELECT es.nombre FROM historial_estado h JOIN estado_solicitud es ON es.id_estado=h.id_estado_nuevo WHERE h.id_solicitud=? ORDER BY h.id_historial', [$id]);
    Marco::igual(['Registrada', 'Asignada', 'En ejecución', 'Finalizada'], array_column($hist, 'nombre'));
    Marco::igual(2, (int) $val('SELECT COUNT(*) FROM reporte_cantidad q JOIN reporte_servicio r ON r.id_reporte=q.id_reporte WHERE r.id_solicitud=?', [$id]), 'una cantidad por servicio');
    $adm->get("/clientes/$idCli/historial"); Marco::contiene($adm->get("/clientes/$idCli/historial")['cuerpo'], $num, 'queda en el historial del cliente');
});

Marco::caso('PI-02', ['RF-044', 'RNF-08'], 'Atomicidad del cierre: si falla un registro intermedio, no queda reporte parcial y la solicitud sigue en ejecución', function () use ($adm, $elena, $t1, $cElena, $uElena, $dia, $empT1, $val) {
    $id = solicitar($elena, $cElena, $uElena, [POZO], $dia(1));
    $adm->post("/solicitudes/$id/asignar", ['id_tecnico' => $empT1, 'fecha_programada' => $dia(1)]); $t1->post("/solicitudes/$id/iniciar");
    $s = \App\Models\Solicitud::encontrar($id);
    $usuario = ['id_usuario' => (int) $val("SELECT id_usuario FROM usuario WHERE correo='tecnico1@demo.green.test'"), 'id_empleado' => $empT1, 'rol' => 'tecnico'];
    $d = ['fecha_ejecucion' => date('Y-m-d'), 'hora_inicio' => '08:00', 'hora_fin' => '09:00', 'recibido_por' => 'X', 'documento_recibe' => '123456', 'conductor' => '', 'placa' => '', 'observaciones' => ''];
    $cant = [['id_tipo_servicio' => POZO, 'cantidad' => '4.5', 'unidad' => 'm3', 'detalle' => '']];
    $bueno = ['sitio' => 'Planta', 'numero_control' => 'CD-9', 'fecha_hora' => date('Y-m-d') . ' 10:00', 'tipo_residuo' => 'Lodos', 'cantidad' => '4.5', 'unidad' => 'm3', 'tiquete_bascula' => ''];
    $malo = ['unidad' => 'galones'] + $bueno; // viola la restricción CHECK de la base de datos en la segunda inserción
    $fallo = false;
    try { \App\Models\Reporte::registrar($s, $usuario, $d, $cant, [$bueno, $malo]); } catch (\Throwable) { $fallo = true; }
    Marco::verdad($fallo, 'la operación debe fallar');
    Marco::igual(0, (int) $val('SELECT COUNT(*) FROM reporte_servicio WHERE id_solicitud=?', [$id]), 'no debe quedar reporte');
    Marco::igual(0, (int) $val('SELECT COUNT(*) FROM reporte_cantidad q JOIN reporte_servicio r ON r.id_reporte=q.id_reporte WHERE r.id_solicitud=?', [$id]));
    Marco::igual('En ejecución', estadoDe($GLOBALS['db'], $id), 'la solicitud no avanza');
    Marco::igual(0, (int) $val("SELECT COUNT(*) FROM historial_estado WHERE id_solicitud=? AND id_estado_nuevo=(SELECT id_estado FROM estado_solicitud WHERE nombre='Finalizada')", [$id]), 'sin historial de cierre');
    Marco::igual("/solicitudes/$id", $t1->post("/solicitudes/$id/reporte", reporteOk())['ubicacion']); Marco::igual('Finalizada', estadoDe($GLOBALS['db'], $id), 'luego se puede reportar bien');
});

Marco::caso('PI-03', ['RF-010', 'RF-009'], 'Auditoría: los accesos, rechazos y cambios quedan registrados con usuario y fecha', function () use ($BASE, $q, $val) {
    $acciones = array_column($q('SELECT DISTINCT accion FROM auditoria'), 'accion');
    foreach (['login', 'login_fallido', 'login_bloqueado', 'logout', 'registro', 'crear', 'cambiar_estado', 'inactivar', 'reactivar', 'modificar', 'descargar_constancia', 'solicitar_recuperacion', 'restablecer_clave', 'reasignar'] as $a) {
        Marco::verdad(in_array($a, $acciones, true), "falta la acción «{$a}» en la bitácora");
    }
    (new Navegador($BASE))->entrar('elena.vargas@demo.test', CLAVE); $n = new Navegador($BASE); $n->entrar('elena.vargas@demo.test', CLAVE); $n->get('/clientes');
    Marco::verdad((int) $val("SELECT COUNT(*) FROM auditoria WHERE accion='acceso_denegado'") > 0, 'los accesos denegados se registran');
    Marco::igual(0, (int) $val('SELECT COUNT(*) FROM auditoria WHERE fecha IS NULL OR accion IS NULL'), 'sin filas incompletas');
    Marco::verdad((int) $val("SELECT COUNT(*) FROM auditoria WHERE accion='cambiar_estado' AND id_usuario IS NOT NULL AND detalle LIKE '%→%'") > 0, 'el cambio de estado guarda quién y de qué a qué');
    $texto = implode(' ', array_column($q('SELECT detalle FROM auditoria WHERE detalle IS NOT NULL'), 'detalle'));
    foreach (['Demo2026', 'Segura2026', 'Temporal2026', 'NuevaClave2026'] as $clave) { Marco::noContiene($texto, $clave, 'la bitácora no debe guardar contraseñas'); }
});

echo "\nPruebas de seguridad\n";
Marco::$tipo = 'seguridad';

Marco::caso('PS-01', ['RF-009', 'RNF-14'], 'Un visitante anónimo es enviado al login desde las 16 rutas protegidas', function () use ($BASE, $cElena) {
    $n = new Navegador($BASE);
    $rutas = ['/', '/clientes', '/clientes/nuevo', "/clientes/$cElena", "/clientes/$cElena/historial", '/empleados', '/empleados/nuevo', '/solicitudes', '/solicitudes/nueva', '/solicitudes/1',
        '/solicitudes/1/reporte', '/solicitudes/1/constancia.pdf', '/mis-direcciones', '/mis-direcciones/nueva', "/clientes/$cElena/ubicaciones/nueva", '/empleados/1/editar'];
    foreach ($rutas as $r) { $x = $n->get($r); Marco::igual(302, $x['codigo'], $r); Marco::contiene((string) $x['ubicacion'], '/login', $r); Marco::noContiene($x['cuerpo'], 'Elena', "$r no debe filtrar contenido"); }
    foreach (['/solicitudes/1/asignar', '/solicitudes/1/cancelar', '/solicitudes/1/iniciar', '/clientes/1/estado', '/empleados/1/estado', '/logout'] as $r) {
        $x = $n->pedir('POST', $r, [], true); Marco::verdad(in_array($x['codigo'], [302, 419], true), "$r sin sesión: {$x['codigo']}");
    }
});

Marco::caso('PS-02', ['RF-009', 'RNF-16'], 'Matriz de permisos: cada rol recibe «acceso denegado» en las rutas que no le corresponden (23 combinaciones denegadas de 42)', function () use ($adm, $t1, $elena, $cElena) {
    $permitido = [ // ruta => roles que SÍ pueden entrar por GET
        '/clientes' => ['adm'], '/clientes/nuevo' => ['adm'], "/clientes/$cElena" => ['adm'], "/clientes/$cElena/historial" => ['adm'], "/clientes/$cElena/editar" => ['adm'],
        '/empleados' => ['adm'], '/empleados/nuevo' => ['adm'], '/empleados/1/editar' => ['adm'],
        '/mis-direcciones' => ['cli'], '/mis-direcciones/nueva' => ['cli'], "/clientes/$cElena/ubicaciones/nueva" => ['adm'],
        '/solicitudes/nueva' => ['adm', 'cli'], '/solicitudes' => ['adm', 'tec', 'cli'], '/' => ['adm', 'tec', 'cli'],
    ];
    $actores = ['adm' => $adm, 'tec' => $t1, 'cli' => $elena]; $comprobadas = 0;
    foreach ($permitido as $ruta => $roles) {
        foreach ($actores as $rol => $actor) {
            $x = $actor->get($ruta);
            if (in_array($rol, $roles, true)) { Marco::verdad(in_array($x['codigo'], [200, 302], true), "$rol debe poder abrir $ruta (fue {$x['codigo']})"); }
            else { Marco::igual(403, $x['codigo'], "$rol no debe abrir $ruta"); $comprobadas++; }
        }
    }
    Marco::igual(23, $comprobadas, 'combinaciones denegadas comprobadas');
});

Marco::caso('PS-03', ['RF-009', 'RF-030', 'RF-039', 'RNF-16'], 'Acceso a datos ajenos (IDOR): ni por la dirección directa se ve la solicitud, la constancia o el reporte de otra persona', function () use ($adm, $elena, $jorge, $t1, $t2, $q, $empT1, $empT2, $cElena, $cJorge) {
    $deElena = $q("SELECT s.id_solicitud, s.id_tecnico, es.nombre e FROM solicitud s JOIN estado_solicitud es ON es.id_estado=s.id_estado WHERE s.id_cliente=? ORDER BY s.id_solicitud", [$cElena]);
    Marco::verdad(count($deElena) >= 2, 'hay datos de Elena');
    foreach ($deElena as $s) {
        $id = $s['id_solicitud'];
        Marco::igual(403, $jorge->get("/solicitudes/$id")['codigo'], "cliente ajeno ve $id");
        Marco::igual(403, $jorge->get("/solicitudes/$id/constancia.pdf")['codigo'], "constancia ajena $id");
        Marco::igual(403, $jorge->post("/solicitudes/$id/cancelar", ['observacion' => 'Intento de cancelar ajena'])['codigo'], "cancelar ajena $id");
        $otro = (int) $s['id_tecnico'] === $empT1 ? $t2 : $t1;
        Marco::igual(403, $otro->get("/solicitudes/$id")['codigo'], "técnico ajeno ve $id"); Marco::igual(403, $otro->get("/solicitudes/$id/reporte")['codigo'], "reporte ajeno $id");
        Marco::igual(403, $otro->post("/solicitudes/$id/iniciar")['codigo'], "iniciar ajena $id");
    }
    $deJorge = $q('SELECT id_solicitud FROM solicitud WHERE id_cliente=? LIMIT 3', [$cJorge]);
    foreach ($deJorge as $s) { Marco::igual(403, $elena->get('/solicitudes/' . $s['id_solicitud'])['codigo']); }
    Marco::igual(404, $adm->get('/solicitudes/99999999')['codigo'], 'id inexistente');
});

Marco::caso('PS-04', ['RNF-13'], 'CSRF: toda acción POST sin token o con token falso se rechaza (419) y no cambia nada', function () use ($adm, $elena, $cElena, $uElena, $dia, $val, $empT1) {
    $antes = [(int) $val('SELECT COUNT(*) FROM solicitud'), (int) $val('SELECT COUNT(*) FROM cliente'), (int) $val('SELECT COUNT(*) FROM empleado'), (int) $val('SELECT COUNT(*) FROM ubicacion')];
    $id = (int) $val("SELECT MIN(id_solicitud) FROM solicitud WHERE id_estado=(SELECT id_estado FROM estado_solicitud WHERE nombre='Registrada')");
    $cuerpos = ['/solicitudes' => ['id_cliente' => $cElena, 'id_ubicacion' => $uElena, 'servicios' => [POZO], 'fecha_preferida' => $dia(3), 'franja' => 'tarde', 'contacto_nombre' => 'X', 'contacto_telefono' => '3005550101'],
        "/solicitudes/$id/asignar" => ['id_tecnico' => $empT1, 'fecha_programada' => $dia(3)], "/solicitudes/$id/cancelar" => ['observacion' => 'sin token'],
        "/solicitudes/$id/iniciar" => [], '/clientes' => ['nombres' => 'Intruso'], "/clientes/$cElena/estado" => [], '/empleados' => ['nombres' => 'Intruso'], '/empleados/1/estado' => [],
        "/clientes/$cElena/ubicaciones" => ['alias' => 'x'], '/mis-direcciones' => ['alias' => 'x']];
    $n = 0;
    foreach ($cuerpos as $ruta => $datos) {
        $actor = in_array($ruta, ['/mis-direcciones'], true) ? $elena : $adm;
        Marco::igual(419, $actor->pedir('POST', $ruta, $datos, true)['codigo'], "$ruta sin token");
        Marco::igual(419, $actor->pedir('POST', $ruta, $datos + ['_csrf' => 'falso' . bin2hex(random_bytes(8))], true)['codigo'], "$ruta con token falso");
        $n += 2;
    }
    Marco::verdad($n >= 20, "$n intentos rechazados");
    Marco::igual($antes, [(int) $val('SELECT COUNT(*) FROM solicitud'), (int) $val('SELECT COUNT(*) FROM cliente'), (int) $val('SELECT COUNT(*) FROM empleado'), (int) $val('SELECT COUNT(*) FROM ubicacion')], 'los datos no cambian');
    Marco::igual('Registrada', estadoDe($GLOBALS['db'], $id), 'el estado no cambia');
    $a = new Navegador($GLOBALS['BASE']); $b = new Navegador($GLOBALS['BASE']); $a->entrar('elena.vargas@demo.test', CLAVE);
    $tokenDeA = $a->csrf(); $b->entrar('jorge.henao@demo.test', CLAVE);
    Marco::igual(419, $b->pedir('POST', '/solicitudes', $cuerpos['/solicitudes'] + ['_csrf' => $tokenDeA], true)['codigo'], 'el token de una sesión no sirve en otra');
});

Marco::caso('PS-05', ['RNF-11'], 'Inyección SQL: 10 cargas maliciosas en login, búsquedas y filtros no producen errores ni exponen ni alteran datos', function () use ($BASE, $adm, $q, $val) {
    $cargas = ["' OR '1'='1", "' OR 1=1--", "admin@demo.green.test'--", "'; DROP TABLE cliente;--", "\" OR \"\"=\"", "' UNION SELECT clave_hash,1,1,1,1,1 FROM usuario--", "%' OR '%'='", "1; DELETE FROM solicitud", "' AND (SELECT COUNT(*) FROM usuario)>0--", "\\'"];
    $antes = [(int) $val('SELECT COUNT(*) FROM cliente'), (int) $val('SELECT COUNT(*) FROM solicitud'), (int) $val('SELECT COUNT(*) FROM usuario')];
    foreach ($cargas as $c) {
        $n = new Navegador($BASE);
        $r = $n->entrar($c, $c); Marco::verdad(in_array($r['codigo'], [302], true), 'login con carga: ' . $r['codigo']);
        Marco::contiene((string) $r['ubicacion'], '/login', 'no debe entrar con la carga: ' . $c);
        $r = $n->entrar('admin@demo.green.test', $c); Marco::contiene((string) $r['ubicacion'], '/login');
        foreach (['/clientes?q=', '/solicitudes?q=', '/solicitudes?estado=', '/solicitudes?tecnico=', '/solicitudes?desde=', '/empleados?q=', '/clientes?estado='] as $ruta) {
            $x = $adm->get($ruta . urlencode($c));
            Marco::verdad(in_array($x['codigo'], [200, 302], true), "$ruta{$c} → {$x['codigo']}");
            Marco::noContiene($x['cuerpo'], '$2y$', 'no debe aparecer ningún hash'); Marco::noContiene(strtolower($x['cuerpo']), 'sqlstate', 'no debe mostrar errores SQL'); Marco::noContiene(strtolower($x['cuerpo']), 'syntax error');
        }
    }
    Marco::igual($antes, [(int) $val('SELECT COUNT(*) FROM cliente'), (int) $val('SELECT COUNT(*) FROM solicitud'), (int) $val('SELECT COUNT(*) FROM usuario')], 'las tablas siguen intactas');
});

Marco::caso('PS-06', ['RNF-12'], 'XSS almacenado: un nombre con <script> y atributos maliciosos se muestra escapado en listados, detalle, solicitud y PDF', function () use ($adm, $q, $val, $dia) {
    $xss = '<script>alert(1)</script>'; $attr = '"><img src=x onerror=alert(2)>';
    $adm->post('/clientes', ['tipo_cliente' => 'residencial', 'tipo_documento' => 'CC', 'documento' => '8880001', 'nombres' => $xss, 'apellidos' => $attr, 'telefono' => '3005558001', 'correo' => 'xss@demo.test', 'autoriza_datos' => '1']);
    $id = (int) $val("SELECT id_cliente FROM cliente WHERE documento='8880001'"); Marco::verdad($id > 0, 'el cliente con esos caracteres se guarda como texto');
    $muni = (int) $val("SELECT id_municipio FROM municipio WHERE nombre='Bello'");
    $adm->post("/clientes/$id/ubicaciones", ['alias' => $xss, 'direccion' => 'Calle 1 # 2-3 ' . $attr, 'id_municipio' => $muni, 'referencia' => $xss, 'contacto_nombre' => $xss, 'contacto_telefono' => '3005558001', 'sis_tipo' => [(string) POZO], 'sis_cant' => ['1'], 'sis_cap' => ['3'], 'sis_desc' => [$xss]]);
    $ub = (int) $val('SELECT id_ubicacion FROM ubicacion WHERE id_cliente=?', [$id]);
    $sol = solicitar($adm, $id, $ub, [POZO], $dia(2), ['contacto_nombre' => $xss, 'descripcion' => $attr]);
    foreach (['/clientes?q=8880001', "/clientes/$id", "/clientes/$id/historial", '/solicitudes?q=8880001', "/solicitudes/$sol", '/solicitudes/nueva?cliente=' . $id, '/'] as $ruta) {
        $c = $adm->get($ruta)['cuerpo'];
        Marco::noContiene($c, '<script>alert(1)</script>', "$ruta no debe contener el script sin escapar");
        Marco::noContiene($c, '"><img src=x', "$ruta no debe cerrar atributos"); Marco::noContiene($c, '<img src=x onerror', "$ruta no debe crear etiquetas");
    }
    Marco::contiene($adm->get("/clientes/$id")['cuerpo'], '&lt;script&gt;alert(1)&lt;/script&gt;', 'el texto se muestra, pero como texto');
    $adm->get('/solicitudes?q=' . urlencode($xss));
    Marco::noContiene($adm->get('/solicitudes?q=' . urlencode($xss))['cuerpo'], '<script>alert(1)</script>', 'el término buscado tampoco se refleja sin escapar');
});

Marco::caso('PS-07', ['RNF-14'], 'Sesión: la cookie es HttpOnly y SameSite, el identificador cambia al autenticarse (fijación) y se invalida al cerrar sesión', function () use ($BASE) {
    $n = new Navegador($BASE);
    $r = $n->get('/login'); Marco::verdad(preg_match('/^Set-Cookie:\s*GREENSESS=([^;]+);(.*)$/mi', $r['cabeceras'], $m) === 1, 'cookie de sesión');
    $antes = $m[1]; Marco::contiene(strtolower($m[2]), 'httponly'); Marco::contiene(strtolower($m[2]), 'samesite=lax');
    $r = $n->post('/login', ['correo' => 'elena.vargas@demo.test', 'clave' => CLAVE]);
    Marco::verdad(preg_match('/^Set-Cookie:\s*GREENSESS=([^;]+)/mi', $r['cabeceras'], $m2) === 1, 'cookie nueva tras autenticarse'); Marco::verdad($m2[1] !== $antes, 'el identificador debe cambiar');
    $viejo = new Navegador($BASE); $viejo->cookie = 'GREENSESS=' . $antes; Marco::igual(302, $viejo->get('/')['codigo'], 'el identificador anterior ya no tiene sesión');
    $guardado = $n->cookie; $n->post('/logout'); $reuso = new Navegador($BASE); $reuso->cookie = $guardado;
    Marco::igual(302, $reuso->get('/')['codigo'], 'la cookie previa al cierre ya no sirve');
    $fijada = new Navegador($BASE); $fijada->cookie = 'GREENSESS=identificadorFijadoPorAtacante0001';
    $r = $fijada->entrar('elena.vargas@demo.test', CLAVE); Marco::contiene($r['cabeceras'], 'Set-Cookie', 'ante un identificador impuesto se emite uno nuevo'); Marco::noContiene($r['cabeceras'], 'identificadorFijadoPorAtacante0001');
});

Marco::caso('PS-08', ['RNF-14'], 'La sesión caduca por inactividad: pasada la hora, la cookie deja de servir', function () use ($BASE) {
    $n = new Navegador($BASE); $n->entrar('elena.vargas@demo.test', CLAVE); Marco::igual(200, $n->get('/')['codigo']);
    $id = substr($n->cookie, strlen('GREENSESS=')); $archivo = getenv('PRUEBAS_SESIONES') . '/sess_' . $id;
    Marco::verdad(is_file($archivo), 'archivo de sesión en el servidor'); $t = file_get_contents($archivo);
    $nuevo = preg_replace('/_ultima\|i:\d+;/', '_ultima|i:' . (time() - 61 * 60) . ';', $t, -1, $c); Marco::igual(1, $c, 'marca de última actividad');
    file_put_contents($archivo, $nuevo);
    $r = $n->get('/'); Marco::igual(302, $r['codigo'], 'tras 61 min sin actividad se exige iniciar sesión'); Marco::contiene((string) $r['ubicacion'], '/login');
});

Marco::caso('PS-09', ['RNF-15'], 'Cabeceras de seguridad presentes en páginas, errores y PDF', function () use ($BASE, $adm, $elena, $q) {
    $fin = (int) $q("SELECT s.id_solicitud FROM solicitud s WHERE s.id_estado=(SELECT id_estado FROM estado_solicitud WHERE nombre='Finalizada') AND s.id_cliente=(SELECT id_cliente FROM usuario WHERE correo='elena.vargas@demo.test') LIMIT 1")[0]['id_solicitud'];
    foreach ([(new Navegador($BASE))->get('/login'), (new Navegador($BASE))->get('/no-existe'), $adm->get('/clientes'), $elena->get("/solicitudes/$fin/constancia.pdf"), $elena->get('/clientes')] as $r) {
        $c = strtolower($r['cabeceras']);
        foreach (['x-content-type-options: nosniff', 'x-frame-options: deny', 'content-security-policy: ', "frame-ancestors 'none'", 'referrer-policy: same-origin'] as $h) { Marco::contiene($c, $h, "cabecera $h en {$r['codigo']}"); }
    }
});

Marco::caso('PS-10', ['RNF-10', 'RNF-16'], 'Las contraseñas en la base de datos son hashes bcrypt: ninguna está en texto claro', function () use ($q) {
    $f = $q('SELECT correo, clave_hash FROM usuario'); Marco::verdad(count($f) >= 8, 'hay usuarios');
    foreach ($f as $u) { Marco::verdad(preg_match('/^\$2y\$1\d\$.{53}$/', $u['clave_hash']) === 1, "{$u['correo']} no tiene hash bcrypt"); foreach (['Demo2026', 'Segura2026', 'Temporal2026'] as $c) { Marco::noContiene($u['clave_hash'], $c); } }
    Marco::igual(count($f), count(array_unique(array_column($f, 'clave_hash'))), 'cada hash lleva su propia sal');
});

Marco::caso('PS-11', ['RNF-17'], 'Errores: rutas inexistentes, métodos no permitidos e identificadores absurdos no revelan rutas ni trazas del servidor', function () use ($BASE, $adm) {
    $pruebas = [[$adm->get('/ruta/que/no/existe'), 404], [$adm->get('/solicitudes/abc'), 404], [$adm->get('/solicitudes/0'), 404], [$adm->get('/solicitudes/-1'), 404], [$adm->get('/clientes/99999999'), 404],
        [$adm->get('/empleados/99999999/editar'), 404], [$adm->pedir('POST', '/login/extra', [], true), 404], [$adm->pedir('DELETE', '/clientes/1', [], true), 405], [$adm->get('/solicitudes/1/constancia.pdf/../../x'), 404]];
    foreach ($pruebas as [$r, $cod]) {
        Marco::igual($cod, $r['codigo']); $c = strtolower($r['cuerpo']);
        foreach (['/home/', 'stack trace', 'pdoexception', '.php on line', 'app/core', 'sqlstate', 'warning:', 'fatal error'] as $x) { Marco::noContiene($c, $x, 'la página de error no debe revelar internos'); }
    }
    $r = $adm->get('/solicitudes?pagina=-5'); Marco::igual(200, $r['codigo'], 'página negativa se normaliza'); $r = $adm->get('/solicitudes?pagina=abc'); Marco::igual(200, $r['codigo']);
    $r = $adm->get('/solicitudes?estado[]=1'); Marco::verdad($r['codigo'] < 500, 'parámetro como arreglo no rompe el servidor'); $r = $adm->get('/clientes?q[]=x'); Marco::verdad($r['codigo'] < 500, 'ídem en clientes');
});

Marco::caso('PS-12', ['RF-003', 'RNF-14'], 'Redirección abierta: el login nunca envía al usuario a un sitio externo', function () use ($BASE) {
    foreach (['//evil.example.com/robo', '/\\evil.example.com', 'https://evil.example.com'] as $destino) {
        $n = new Navegador($BASE);
        $ch = curl_init($BASE . '/' . ltrim($destino, '/')); curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true]); $r = curl_exec($ch);
        if (preg_match('/GREENSESS=([^;]+)/', $r, $m)) { $n->cookie = 'GREENSESS=' . $m[1]; }
        $x = $n->entrar('elena.vargas@demo.test', CLAVE);
        Marco::verdad(!str_contains((string) $x['ubicacion'], 'evil.example.com'), 'redirigió a ' . $x['ubicacion']);
    }
});

Marco::caso('PS-13', ['RF-001', 'RNF-16'], 'Datos personales: el registro exige y guarda la autorización del titular; el cliente no puede elevar su rol ni cambiar datos ajenos enviando campos extra', function () use ($BASE, $q, $val, $elena) {
    $n = new Navegador($BASE);
    $n->post('/registro', ['tipo_cliente' => 'residencial', 'tipo_documento' => 'CC', 'documento' => '9990001', 'nombres' => 'Rol', 'apellidos' => 'Elevado', 'telefono' => '3005559001', 'correo' => 'rol.elevado@demo.test',
        'clave' => 'Segura2026', 'clave2' => 'Segura2026', 'autoriza_datos' => '1', 'rol' => 'administrador', 'id_rol' => '1', 'id_empleado' => '1', 'activo' => '0']);
    $u = $q("SELECT r.nombre rol, u.id_empleado, u.activo FROM usuario u JOIN rol r ON r.id_rol=u.id_rol WHERE u.correo='rol.elevado@demo.test'")[0];
    Marco::igual('cliente', $u['rol'], 'rol forzado'); Marco::verdad($u['id_empleado'] === null, 'sin empleado'); Marco::igual(1, (int) $u['activo']);
    $otro = (int) $val("SELECT id_cliente FROM cliente WHERE documento='2000000013'"); $tel = $val('SELECT telefono FROM cliente WHERE id_cliente=?', [$otro]);
    $elena->post("/clientes/$otro", ['tipo_cliente' => 'residencial', 'tipo_documento' => 'CC', 'documento' => '2000000013', 'nombres' => 'Hack', 'apellidos' => 'X', 'telefono' => '3009999999', 'correo' => 'hack@demo.test']);
    Marco::igual($tel, $val('SELECT telefono FROM cliente WHERE id_cliente=?', [$otro]), 'el cliente no edita a otros');
    $totalAntes = (int) $val('SELECT COUNT(*) FROM solicitud'); $deOtroAntes = (int) $val('SELECT COUNT(*) FROM solicitud WHERE id_cliente=?', [$otro]);
    $elena->post('/solicitudes', ['id_cliente' => $otro, 'id_ubicacion' => $GLOBALS['uJorge'], 'servicios' => [TANQUE], 'fecha_preferida' => date('Y-m-d'), 'franja' => 'tarde', 'contacto_nombre' => 'X', 'contacto_telefono' => '3005550101', 'canal' => 'presencial']);
    Marco::igual($deOtroAntes, (int) $val('SELECT COUNT(*) FROM solicitud WHERE id_cliente=?', [$otro]), 'no se crean solicitudes a nombre del cliente ajeno');
    Marco::igual($totalAntes, (int) $val('SELECT COUNT(*) FROM solicitud'), 'la sede ajena hace que se rechace por completo');
});
