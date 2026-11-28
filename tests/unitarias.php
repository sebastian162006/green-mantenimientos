<?php
declare(strict_types=1);

/** Pruebas unitarias: reglas de dominio, validación, utilidades y generación del PDF. Se ejecutan en proceso. */

use App\Core\{Auth, Pdf, Validator};
use App\Domain\{EstadoSolicitud, Politica};

Marco::$tipo = 'unitaria';

Marco::caso('PU-01', ['RF-036'], 'Máquina de estados: las 7 combinaciones válidas (6 transiciones, cada una con su rol)', function () {
    $validas = [['Registrada', 'Asignada', 'administrador'], ['Registrada', 'Cancelada', 'administrador'], ['Registrada', 'Cancelada', 'cliente'],
        ['Asignada', 'En ejecución', 'tecnico'], ['Asignada', 'Cancelada', 'administrador'], ['En ejecución', 'Finalizada', 'tecnico'], ['En ejecución', 'Cancelada', 'administrador']];
    foreach ($validas as [$d, $h, $r]) { Marco::verdad(EstadoSolicitud::permitida($d, $h, $r), "$d → $h ($r) debería permitirse"); }
});
Marco::caso('PU-02', ['RF-036'], 'Máquina de estados: las otras 68 de las 75 combinaciones (5×5×3) se rechazan', function () {
    $validas = ['Registrada>Asignada>administrador', 'Registrada>Cancelada>administrador', 'Registrada>Cancelada>cliente', 'Asignada>En ejecución>tecnico',
        'Asignada>Cancelada>administrador', 'En ejecución>Finalizada>tecnico', 'En ejecución>Cancelada>administrador'];
    $rechazadas = 0;
    foreach (EstadoSolicitud::todos() as $d) {
        foreach (EstadoSolicitud::todos() as $h) {
            foreach (['administrador', 'tecnico', 'cliente'] as $r) {
                if (in_array("$d>$h>$r", $validas, true)) { continue; }
                Marco::verdad(!EstadoSolicitud::permitida($d, $h, $r), "$d → $h ($r) debería rechazarse");
                $rechazadas++;
            }
        }
    }
    Marco::igual(68, $rechazadas, 'combinaciones rechazadas');
});
Marco::caso('PU-03', ['RF-036'], 'Los estados finales (Finalizada, Cancelada) no admiten ninguna transición', function () {
    foreach (['Finalizada', 'Cancelada'] as $e) {
        Marco::verdad(EstadoSolicitud::esFinal($e), "$e es final");
        foreach (['administrador', 'tecnico', 'cliente'] as $r) { Marco::igual([], EstadoSolicitud::destinos($e, $r), "$e/$r"); }
    }
});
Marco::caso('PU-04', ['RF-009', 'RF-039', 'RF-030'], 'Política de acceso a la solicitud por rol y propiedad', function () {
    $s = ['id_tecnico' => 7, 'id_cliente' => 3];
    Marco::verdad(Politica::puedeVerSolicitud(['rol' => 'administrador'], $s), 'admin ve todo');
    Marco::verdad(Politica::puedeVerSolicitud(['rol' => 'tecnico', 'id_empleado' => 7], $s), 'técnico asignado ve');
    Marco::verdad(!Politica::puedeVerSolicitud(['rol' => 'tecnico', 'id_empleado' => 8], $s), 'otro técnico no ve');
    Marco::verdad(Politica::puedeVerSolicitud(['rol' => 'cliente', 'id_cliente' => 3], $s), 'cliente dueño ve');
    Marco::verdad(!Politica::puedeVerSolicitud(['rol' => 'cliente', 'id_cliente' => 4], $s), 'otro cliente no ve');
    Marco::verdad(!Politica::puedeVerSolicitud(['rol' => 'desconocido'], $s), 'rol desconocido no ve');
});
Marco::caso('PU-05', ['RF-008'], 'Política de contraseñas: rechaza cortas y sin mayúscula, minúscula o número; acepta la válida', function () {
    foreach (['Ab1', 'abcdefg1', 'ABCDEFG1', 'Abcdefgh', '', '        '] as $mala) { Marco::verdad(Validator::passwordErrors($mala) !== [], "«{$mala}» debería rechazarse"); }
    Marco::igual([], Validator::passwordErrors('Segura2026'));
});
Marco::caso('PU-06', ['RF-024', 'RF-012'], 'Validador: campos obligatorios, correo, teléfono colombiano, documento', function () {
    $e = Validator::validate(['correo' => 'no-es-correo', 'telefono' => '12345', 'documento' => '12', 'nombre' => ''],
        ['correo' => 'required|email', 'telefono' => 'required|phone', 'documento' => 'required|document', 'nombre' => 'required']);
    foreach (['correo', 'telefono', 'documento', 'nombre'] as $c) { Marco::verdad(isset($e[$c]), "debe fallar $c"); }
    $ok = Validator::validate(['correo' => 'a@b.co', 'telefono' => '300 123-4567', 'documento' => '1234567', 'nombre' => 'Ana'],
        ['correo' => 'required|email', 'telefono' => 'required|phone', 'documento' => 'required|document', 'nombre' => 'required']);
    Marco::igual([], $ok);
    foreach (['3001234567', '+57 300 123 4567', '6044441122', '4441122'] as $t) { Marco::igual([], Validator::validate(['t' => $t], ['t' => 'phone']), "teléfono $t"); }
    foreach (['30012', 'abc', '30012345678901', '12345', '3001234'.'5678'.'9'] as $t) { Marco::verdad(Validator::validate(['t' => $t], ['t' => 'phone']) !== [], "teléfono $t debería fallar"); }
});
Marco::caso('PU-07', ['RF-025'], 'Validador: fecha válida, fecha pasada rechazada, hoy y futuro aceptados', function () {
    $r = ['f' => 'required|date|today_or_after'];
    Marco::verdad(Validator::validate(['f' => date('Y-m-d', strtotime('-1 day'))], $r) !== [], 'ayer debe rechazarse');
    Marco::verdad(Validator::validate(['f' => '2026-02-30'], $r) !== [], 'fecha inexistente debe rechazarse');
    Marco::verdad(Validator::validate(['f' => 'mañana'], $r) !== [], 'texto debe rechazarse');
    Marco::igual([], Validator::validate(['f' => date('Y-m-d')], $r), 'hoy');
    Marco::igual([], Validator::validate(['f' => date('Y-m-d', strtotime('+30 days'))], $r), 'futuro');
});
Marco::caso('PU-08', ['RF-042', 'RF-043'], 'Validador: horas HH:MM, cantidades decimales positivas con coma o punto', function () {
    foreach (['08:30', '23:59', '00:00'] as $h) { Marco::igual([], Validator::validate(['h' => $h], ['h' => 'time']), $h); }
    foreach (['24:00', '8:5', '12:60', 'abc'] as $h) { Marco::verdad(Validator::validate(['h' => $h], ['h' => 'time']) !== [], "$h debe fallar"); }
    foreach (['4.5', '4,5', '10', '0.25'] as $c) { Marco::igual([], Validator::validate(['c' => $c], ['c' => 'decimal']), $c); }
    foreach (['0', '-3', '1.234', 'x'] as $c) { Marco::verdad(Validator::validate(['c' => $c], ['c' => 'decimal']) !== [], "$c debe fallar"); }
});
Marco::caso('PU-09', ['RNF-10'], 'Las contraseñas se guardan con bcrypt, con sal distinta por usuario y verificables', function () {
    $h1 = Auth::hash('Segura2026'); $h2 = Auth::hash('Segura2026');
    Marco::verdad(str_starts_with($h1, '$2y$10$'), 'prefijo bcrypt cost 10');
    Marco::verdad($h1 !== $h2, 'sal distinta');
    Marco::verdad(password_verify('Segura2026', $h1) && !password_verify('segura2026', $h1), 'verificación');
    Marco::noContiene($h1, 'Segura2026');
});
Marco::caso('PU-10', ['RNF-12'], 'La función e() neutraliza etiquetas, comillas y atributos (XSS)', function () {
    $x = e('<script>alert("x")</script>');
    Marco::noContiene($x, '<script>'); Marco::contiene($x, '&lt;script&gt;');
    $y = e('" onmouseover="alert(1)');
    Marco::noContiene($y, '"'); Marco::igual('', e(null));
}, 'unitaria');
Marco::caso('PU-11', ['RF-046'], 'Formato numérico y de fechas en español (coma decimal, sin ceros sobrantes)', function () {
    Marco::igual('4,5', num_es('4.50')); Marco::igual('10', num_es(10)); Marco::igual('1.234,56', num_es(1234.56)); Marco::igual('0,25', num_es('0.25'));
    Marco::igual('18 oct 2026', fecha_es('2026-10-18')); Marco::igual('—', fecha_es(null));
    Marco::igual('Portal web', canal_texto('web'));
});
Marco::caso('PU-12', ['RF-046'], 'El generador de PDF produce un archivo válido (cabecera, xref, %%EOF) con texto en tildes y ñ', function () {
    $r = ['id_reporte' => 1, 'fecha_ejecucion' => '2026-10-18', 'hora_inicio' => '08:30', 'hora_fin' => '10:15', 'recibido_por' => 'Peña Núñez', 'documento_recibe' => '123456',
        'conductor' => null, 'placa' => null, 'observaciones' => 'Evacuación sin novedad', 'codigo_verificacion' => 'ABCDEF123456', 'tec_nombres' => 'Andrés', 'tec_apellidos' => 'Ruiz',
        'cantidades' => [['servicio' => 'Mantenimiento de pozo séptico', 'cantidad' => '4.5', 'unidad' => 'm3', 'detalle' => '']], 'disposiciones' => []];
    $s = ['numero' => 'S-2026-00001', 'cli_nombres' => 'Peña', 'cli_apellidos' => 'Núñez', 'cli_documento' => '123456', 'sede' => 'Casa', 'direccion' => 'Calle 1 # 2-3', 'referencia' => null,
        'municipio' => 'Medellín', 'contacto_nombre' => 'Peña', 'contacto_telefono' => '3001234567', 'canal' => 'web', 'fecha_preferida' => '2026-10-18', 'fecha_programada' => '2026-10-18',
        'tec_nombres' => 'Andrés', 'tec_apellidos' => 'Ruiz', 'items' => [['servicio' => 'Mantenimiento de pozo séptico', 'sistema_tipo' => 'Pozo séptico', 'sistema_cantidad' => 1, 'capacidad_m3' => '4.5']]];
    $bytes = \App\Domain\ConstanciaPdf::construir($s, $r, []);
    Marco::verdad(str_starts_with($bytes, '%PDF-1.'), 'cabecera'); Marco::contiene($bytes, 'xref'); Marco::verdad(str_ends_with(rtrim($bytes), '%%EOF'), 'fin de archivo');
    $f = tempnam(sys_get_temp_dir(), 'pdf'); file_put_contents($f, $bytes);
    $txt = shell_exec('pdftotext ' . escapeshellarg($f) . ' - 2>&1') ?? '';
    unlink($f);
    Marco::contiene($txt, 'S-2026-00001'); Marco::contiene($txt, 'Mantenimiento de pozo séptico'); Marco::contiene($txt, 'Peña');
});
Marco::caso('PU-13', ['RNF-05', 'RNF-06'], 'Utilidades de interfaz: enlaces de llamada, WhatsApp y mapa, saludo, fecha larga, iniciales y días restantes', function () {
    Marco::igual('https://wa.me/573173633552', whatsapp_url('317 363 35 52'), 'celular con espacios');
    Marco::igual('https://wa.me/573173633552', whatsapp_url('+57 317 363 35 52'), 'ya trae el indicativo');
    Marco::igual('https://wa.me/573173633552?text=Hola%20mundo', whatsapp_url('3173633552', 'Hola mundo'), 'con mensaje');
    Marco::igual('', whatsapp_url('4441397'), 'un fijo local no sirve para WhatsApp'); Marco::igual('', whatsapp_url(null), 'sin teléfono');
    Marco::igual('tel:+576044441397', tel_url('604 444 13 97'), 'PBX de 10 dígitos'); Marco::igual('tel:4441397', tel_url('444 13 97'), 'fijo local');
    Marco::igual('tel:+573005550101', tel_url('+57 300 555 0101')); Marco::igual('', tel_url('123'), 'muy corto');
    Marco::igual('https://www.google.com/maps/search/?api=1&query=Calle%201%20%23%202-3%2C%20Medell%C3%ADn%2C%20Antioquia%2C%20Colombia', mapa_url('Calle 1 # 2-3', 'Medellín'));
    Marco::igual('Buenos días', saludo(0)); Marco::igual('Buenos días', saludo(11)); Marco::igual('Buenas tardes', saludo(12)); Marco::igual('Buenas tardes', saludo(18)); Marco::igual('Buenas noches', saludo(19));
    Marco::igual('viernes 27 de noviembre de 2026', fecha_larga_es('2026-11-27')); Marco::igual('domingo 1 de enero de 2023', fecha_larga_es('2023-01-01'));
    Marco::igual('EV', iniciales(['nombres' => 'elena', 'apellidos' => 'Vargas Soto'])); Marco::igual('Á', iniciales(['nombres' => 'Álvaro', 'apellidos' => ''])); Marco::igual('A', iniciales(['nombres' => '', 'apellidos' => '', 'correo' => 'admin@x.co']));
    Marco::igual(['Hoy', 'hoy'], relativo_dias('2026-11-27', '2026-11-27')); Marco::igual(['Mañana', 'pronto'], relativo_dias('2026-11-28', '2026-11-27'));
    Marco::igual(['En 4 días', ''], relativo_dias('2026-12-01', '2026-11-27')); Marco::igual(['Atrasado 1 día', 'tarde'], relativo_dias('2026-11-26', '2026-11-27')); Marco::igual(['Atrasado 7 días', 'tarde'], relativo_dias('2026-11-20', '2026-11-27'));
    Marco::igual(['', ''], relativo_dias(null));
});
Marco::caso('PU-14', ['RF-046', 'RNF-05'], 'La constancia en PDF lleva el logo de la empresa incrustado y sus datos (NIT, dirección, teléfonos); la tabla de referencias cruzadas es coherente', function () {
    $r = ['id_reporte' => 1, 'fecha_ejecucion' => '2026-10-18', 'hora_inicio' => '08:30', 'hora_fin' => '10:15', 'recibido_por' => 'Peña Núñez', 'documento_recibe' => '123456',
        'conductor' => null, 'placa' => null, 'observaciones' => str_repeat('Observación larga. ', 90), 'codigo_verificacion' => 'ABCDEF123456', 'tec_nombres' => 'Andrés', 'tec_apellidos' => 'Ruiz',
        'cantidades' => [['servicio' => 'Mantenimiento de pozo séptico', 'cantidad' => '4.5', 'unidad' => 'm3', 'detalle' => '']], 'disposiciones' => []];
    $s = ['numero' => 'S-2026-00001', 'cli_nombres' => 'Peña', 'cli_apellidos' => 'Núñez', 'cli_documento' => '123456', 'sede' => 'Casa', 'direccion' => 'Calle 1 # 2-3', 'referencia' => null,
        'municipio' => 'Medellín', 'contacto_nombre' => 'Peña', 'contacto_telefono' => '3001234567', 'canal' => 'web', 'fecha_preferida' => '2026-10-18', 'fecha_programada' => '2026-10-18',
        'tec_nombres' => 'Andrés', 'tec_apellidos' => 'Ruiz', 'items' => [['servicio' => 'Mantenimiento de pozo séptico', 'sistema_tipo' => 'Pozo séptico', 'sistema_cantidad' => 1, 'capacidad_m3' => '4.5']]];
    $hist = []; for ($i = 0; $i < 70; $i++) { $hist[] = ['fecha' => '2026-10-18 08:00:00', 'estado_nuevo' => 'Registrada', 'observacion' => "Fila $i"]; }
    $bytes = \App\Domain\ConstanciaPdf::construir($s, $r, $hist);
    Marco::contiene($bytes, '/Subtype /Image'); Marco::contiene($bytes, '/Filter /FlateDecode');
    // cada entrada de la tabla xref debe apuntar al inicio de su objeto
    Marco::verdad(preg_match('/startxref\n(\d+)\n%%EOF/', $bytes, $m) === 1, 'startxref'); $x = (int) $m[1];
    Marco::igual('xref', substr($bytes, $x, 4), 'startxref apunta a la tabla');
    preg_match('/xref\n0 (\d+)\n/', $bytes, $m); $n = (int) $m[1]; $base = $x + strlen("xref\n0 $n\n");
    for ($i = 1; $i < $n; $i++) { $off = (int) substr($bytes, $base + $i * 20, 10); Marco::igual("$i 0 obj", substr($bytes, $off, strlen("$i 0 obj")), "objeto $i en su posición"); }
    $f = tempnam(sys_get_temp_dir(), 'pdf'); file_put_contents($f, $bytes);
    $info = (string) shell_exec('pdfinfo ' . escapeshellarg($f) . ' 2>&1'); $img = (string) shell_exec('pdfimages -list ' . escapeshellarg($f) . ' 2>&1'); $txt = (string) shell_exec('pdftotext ' . escapeshellarg($f) . ' - 2>&1');
    unlink($f);
    Marco::verdad(preg_match('/Pages:\s+(\d+)/', $info, $pg) === 1 && (int) $pg[1] >= 2, 'el documento largo ocupa varias páginas y se abre sin errores');
    Marco::verdad(preg_match('/^\s*1\s+0\s+image\s+540\s+172\s+rgb/m', $img) === 1, 'el logo (540×172, RGB) está en la primera página: ' . $img);
    Marco::verdad(preg_match_all('/^\s*\d+\s+\d+\s+image\s/m', $img) === 1, 'el logo se incrusta una sola vez');
    foreach (['NIT 901.657.098-1', 'Copacabana - Antioquia', '317 363 35 52', '604 444 13 97', 'CONSTANCIA DE SERVICIO', 'Green Mantenimientos & Servicios Ambientales S.A.S.'] as $d) { Marco::contiene($txt, $d, 'encabezado de la constancia'); }
});
Marco::caso('PU-15', ['RF-017', 'RF-018', 'RNF-05'], 'La capacidad de un sistema se muestra en la unidad registrada: m³ para pozos y trampas grandes, litros para los pequeños', function () {
    Marco::igual('4,5 m³', capacidad_texto('4.5', 'm3'), 'pozo en m³');
    Marco::igual('0,8 m³', capacidad_texto('0.80', 'm3'), 'trampa en m³');
    Marco::igual('150 L', capacidad_texto('0.15', 'L'), 'trampa pequeña en litros');
    Marco::igual('100 L', capacidad_texto('0.1', 'L'), 'el mínimo, 100 litros');
    Marco::igual('125 L', capacidad_texto('0.125', 'L'), 'litros que no son múltiplo de 10');
    Marco::igual('1.500 L', capacidad_texto('1.5', 'L'), 'miles de litros con separador');
    Marco::igual('6 m³', capacidad_texto('6', null), 'sin unidad guardada se asume m³');
    Marco::igual('', capacidad_texto(null, 'm3'), 'sin capacidad'); Marco::igual('', capacidad_texto('', 'L'), 'capacidad vacía');
});
