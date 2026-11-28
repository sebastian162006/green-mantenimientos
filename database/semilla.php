<?php
declare(strict_types=1);

/**
 * Datos de demostración 100 % sintéticos (nombres, documentos y teléfonos
 * inventados) para probar y mostrar el sistema. No contiene datos reales.
 * Uso:  php database/semilla.php
 * Clave de todas las cuentas de demostración: Demo2026*
 */
require __DIR__ . '/../app/bootstrap.php';

use App\Domain\EstadoSolicitud;
use App\Models\{Catalogo, Cliente, Empleado, Reporte, Solicitud, Ubicacion, Usuario};
use App\Core\Database;

const CLAVE = 'Demo2026*';
$hoy = new DateTimeImmutable('today');
$dia = fn (int $d): string => $hoy->modify(($d >= 0 ? '+' : '') . $d . ' days')->format('Y-m-d');

$tipoEmp = array_column(Catalogo::tiposEmpleado(), 'id_tipo_empleado', 'nombre');
$ids = [];
foreach ([
    ['adm', 'Administrador', 'Laura', 'Mejía Restrepo', '1000000001', '3000000001', 'admin@demo.green.test', 'administrador'],
    ['t1',  'Técnico', 'Andrés', 'Ruiz Cano', '1000000002', '3000000002', 'tecnico1@demo.green.test', 'tecnico'],
    ['t2',  'Técnico', 'Camilo', 'Patiño Gil', '1000000003', '3000000003', 'tecnico2@demo.green.test', 'tecnico'],
    ['ase', 'Asesor comercial', 'Marta', 'Ospina Londoño', '1000000004', '3000000004', 'asesor@demo.green.test', null],
] as [$k, $cargo, $n, $a, $doc, $tel, $correo, $rol]) {
    $idE = Empleado::crear(['documento' => $doc, 'nombres' => $n, 'apellidos' => $a, 'telefono' => $tel, 'correo' => $correo, 'id_tipo_empleado' => $tipoEmp[$cargo]]);
    $ids[$k] = ['emp' => $idE];
    if ($rol) { $ids[$k]['usr'] = Usuario::crear($correo, CLAVE, $rol, null, $idE); }
}
$mun = array_column(Catalogo::municipios(), 'id_municipio', 'nombre');
$tsis = array_column(Catalogo::tiposSistema(), 'id_tipo_sistema', 'nombre');
$tserv = array_column(Catalogo::tiposServicio(), 'id_tipo_servicio', 'nombre');

$clientes = [
    ['residencial', 'CC', '2000000011', 'Elena', 'Vargas Soto', '3010000011', 'elena.vargas@demo.test', 'Casa campestre', 'Vereda La Palma, parcelación Los Cedros lote 7', 'Rionegro', 'Portón verde, tercer lote después de la tienda', [['Pozo séptico', 1, '4.5']]],
    ['comercial', 'NIT', '9000000012', 'Restaurante El Fogón', null, '3010000012', 'admin@elfogon.demo.test', 'Local principal', 'Calle 10 # 40-25, El Poblado', 'Medellín', 'Frente al parque', [['Trampa de grasa', 2, '0.8'], ['Pozo séptico', 1, '6']]],
    ['residencial', 'CC', '2000000013', 'Jorge', 'Henao Mora', '3010000013', 'jorge.henao@demo.test', 'Casa', 'Carrera 48 # 62-10, barrio Suramérica', 'Itagüí', null, [['Tanque de agua potable', 2, '2']]],
    ['comercial', 'NIT', '9000000014', 'Conjunto Residencial Mirador', null, '3010000014', 'administracion@mirador.demo.test', 'Torres 1 a 3', 'Calle 75 Sur # 40-100', 'Sabaneta', 'Portería principal', [['Tanque de agua potable', 3, '15'], ['Trampa de grasa', 1, '1.2']]],
    ['residencial', 'CC', '2000000015', 'Patricia', 'Arango Ríos', '3010000015', 'patricia.arango@demo.test', 'Finca', 'Vereda San Ignacio, km 3 vía Barbosa', 'Barbosa', 'Entrada por el trapiche', [['Pozo séptico', 2, '5']]],
    ['comercial', 'NIT', '9000000016', 'Panadería La Espiga', null, '3010000016', 'contacto@laespiga.demo.test', 'Sede Bello', 'Carrera 50 # 45-30', 'Bello', null, [['Trampa de grasa', 1, '0.15', 'L']]],
    ['residencial', 'CC', '2000000017', 'Santiago', 'Ceballos Duque', '3010000017', 'santiago.ceballos@demo.test', 'Apartamento', 'Calle 30 # 82-14', 'Medellín', null, [['Tanque de agua potable', 1, '1']]],
    ['comercial', 'NIT', '9000000018', 'Hotel Campestre Los Almendros', null, '3010000018', 'gerencia@losalmendros.demo.test', 'Hotel', 'Km 2 vía Las Palmas', 'El Retiro', 'Cartel de madera en la entrada', [['Pozo séptico', 2, '8'], ['Trampa de grasa', 1, '1.5'], ['Tanque de agua potable', 2, '10']]],
];
$cli = [];
foreach ($clientes as $i => [$tipo, $td, $doc, $nom, $ape, $tel, $correo, $alias, $dir, $m, $ref, $sist]) {
    $id = Cliente::crear(['tipo_cliente' => $tipo, 'tipo_documento' => $td, 'documento' => $doc, 'nombres' => $nom, 'apellidos' => $ape ?? '', 'telefono' => $tel, 'correo' => $correo, 'autoriza_datos' => 1]);
    $ub = Ubicacion::crear($id, ['alias' => $alias, 'direccion' => $dir, 'id_municipio' => $mun[$m], 'referencia' => $ref ?? '', 'contacto_nombre' => trim($nom . ' ' . ($ape ?? '')), 'contacto_telefono' => $tel],
        array_map(fn ($s) => ['id_tipo_sistema' => $tsis[$s[0]], 'cantidad' => $s[1], 'capacidad_m3' => $s[2], 'capacidad_unidad' => $s[3] ?? 'm3', 'descripcion' => ''], $sist));
    $cli[$i] = ['id' => $id, 'ub' => $ub, 'tel' => $tel, 'nombre' => trim($nom . ' ' . ($ape ?? ''))];
    if ($i < 3) { $cli[$i]['usr'] = Usuario::crear($correo, CLAVE, 'cliente', $id); }
}

$adm = ['id_usuario' => $ids['adm']['usr'], 'id_empleado' => $ids['adm']['emp'], 'rol' => 'administrador'];
$tec = [1 => ['id_usuario' => $ids['t1']['usr'], 'id_empleado' => $ids['t1']['emp'], 'rol' => 'tecnico'], 2 => ['id_usuario' => $ids['t2']['usr'], 'id_empleado' => $ids['t2']['emp'], 'rol' => 'tecnico']];

/** Crea una solicitud y la lleva hasta el estado pedido usando las reglas reales del dominio. */
$crear = function (int $c, array $servicios, string $canal, int $diaPref, string $hasta, int $t = 1, ?array $rep = null) use ($cli, $tserv, $adm, $tec, $ids, $dia): int {
    $sis = Ubicacion::sistemas($cli[$c]['ub']);
    $items = [];
    foreach ($servicios as $nombre) {
        $idT = $tserv[$nombre];
        $tipoSis = Database::val('SELECT id_tipo_sistema FROM tipo_servicio WHERE id_tipo_servicio = ?', [$idT]);
        $idSis = null;
        foreach ($sis as $s) { if ($tipoSis && (int) $s['id_tipo_sistema'] === (int) $tipoSis) { $idSis = (int) $s['id_sistema']; break; } }
        $items[] = ['id_tipo_servicio' => $idT, 'id_sistema' => $idSis, 'nota' => ''];
    }
    $usr = isset($cli[$c]['usr']) && $canal === 'web' ? ['id_usuario' => $cli[$c]['usr'], 'rol' => 'cliente'] : $adm;
    $id = Solicitud::crear(['id_cliente' => $cli[$c]['id'], 'id_ubicacion' => $cli[$c]['ub'], 'canal' => $canal, 'fecha_preferida' => $dia($diaPref), 'franja' => 'cualquiera',
        'contacto_nombre' => $cli[$c]['nombre'], 'contacto_telefono' => $cli[$c]['tel'], 'descripcion' => ''], $items, (int) $usr['id_usuario']);
    if ($hasta === 'Cancelada') { Solicitud::cambiarEstado($id, EstadoSolicitud::CANCELADA, $adm, 'Cancelada: el cliente reprogramó con otra empresa.'); return $id; }
    if ($hasta === 'Registrada') { return $id; }
    Solicitud::asignar($id, $ids['t' . $t]['emp'], $dia($diaPref), $adm);
    if ($hasta === 'Asignada') { return $id; }
    Solicitud::cambiarEstado($id, EstadoSolicitud::EN_EJECUCION, $tec[$t], 'El técnico inició el servicio en el sitio.');
    if ($hasta === 'En ejecución') { return $id; }
    $s = Solicitud::encontrar($id);
    $cant = []; $disp = []; $haySolidos = false; $hayPozo = false; $uniDisp = 'm3';
    foreach ($s['items'] as $it) {
        $uniQ = ($it['unidad_sugerida'] === 'm3' && ($it['capacidad_unidad'] ?? 'm3') === 'L') ? 'L' : $it['unidad_sugerida'];
        $cant[] = ['id_tipo_servicio' => (int) $it['id_tipo_servicio'], 'cantidad' => $rep['cant'][$it['servicio']] ?? '1', 'unidad' => $uniQ, 'detalle' => ''];
        if (in_array($uniQ, ['m3', 'L'], true)) { $haySolidos = true; $uniDisp = $uniDisp === 'L' ? 'L' : $uniQ; }
        if (str_contains(mb_strtolower($it['servicio']), 'pozo séptico')) { $hayPozo = true; }
    }
    if ($haySolidos) {
        $disp[] = ['sitio' => 'Planta de tratamiento (demostración)', 'numero_control' => 'CD-' . random_int(10000, 99999), 'fecha_hora' => $dia($diaPref) . ' 15:30', 'tipo_residuo' => $hayPozo ? 'Lodos de pozo séptico' : 'Grasas y residuos de trampa de grasa', 'cantidad' => $rep['disp'] ?? '4', 'unidad' => $uniDisp, 'tiquete_bascula' => ''];
    }
    Reporte::registrar($s, $tec[$t], ['fecha_ejecucion' => $dia($diaPref), 'hora_inicio' => '08:30', 'hora_fin' => '10:15', 'recibido_por' => $cli[$c]['nombre'], 'documento_recibe' => '2000000099', 'conductor' => 'Fabio Zapata', 'placa' => 'DEM123', 'observaciones' => 'Servicio sin novedad. Datos de demostración.'], $cant, $disp);
    return $id;
};

// Historial finalizado (semanas anteriores)
$crear(0, ['Mantenimiento de pozo séptico'], 'telefono', -40, 'Finalizada', 1, ['cant' => ['Mantenimiento de pozo séptico' => '4.5'], 'disp' => '4.5']);
$crear(1, ['Mantenimiento de trampa de grasa'], 'whatsapp', -32, 'Finalizada', 2, ['cant' => ['Mantenimiento de trampa de grasa' => '1.6'], 'disp' => '1.6']);
$crear(3, ['Mantenimiento de tanques de agua potable'], 'telefono', -28, 'Finalizada', 1, ['cant' => ['Mantenimiento de tanques de agua potable' => '3']]);
$crear(4, ['Mantenimiento de pozo séptico'], 'presencial', -21, 'Finalizada', 2, ['cant' => ['Mantenimiento de pozo séptico' => '9'], 'disp' => '9']);
$crear(7, ['Mantenimiento de pozo séptico', 'Mantenimiento de trampa de grasa'], 'telefono', -15, 'Finalizada', 1, ['cant' => ['Mantenimiento de pozo séptico' => '14', 'Mantenimiento de trampa de grasa' => '1.5'], 'disp' => '15.5']);
$crear(2, ['Mantenimiento de tanques de agua potable'], 'web', -9, 'Finalizada', 2, ['cant' => ['Mantenimiento de tanques de agua potable' => '2']]);
// En curso
$crear(1, ['Mantenimiento de pozo séptico'], 'web', 0, 'En ejecución', 2);
$crear(5, ['Mantenimiento de trampa de grasa'], 'whatsapp', 0, 'En ejecución', 1);
$crear(3, ['Mantenimiento de trampa de grasa'], 'telefono', 2, 'Asignada', 2);
$crear(6, ['Mantenimiento de tanques de agua potable'], 'telefono', 3, 'Asignada', 1);
$crear(0, ['Mantenimiento de pozo séptico'], 'web', 5, 'Asignada', 1);
// Pendientes y canceladas
$crear(2, ['Instalaciones de pozos y trampas'], 'web', 4, 'Registrada');
$crear(4, ['Mantenimiento de pozo séptico'], 'telefono', 6, 'Registrada');
$crear(7, ['Mantenimiento de tanques de agua potable'], 'presencial', 8, 'Registrada');
$crear(5, ['Instalaciones de pozos y trampas'], 'whatsapp', -3, 'Cancelada');
$crear(6, ['Instalaciones de pozos y trampas'], 'telefono', 1, 'Cancelada');
// Trampa pequeña (150 L): la cantidad atendida se registra en litros.
$crear(5, ['Mantenimiento de trampa de grasa'], 'presencial', -12, 'Finalizada', 2, ['cant' => ['Mantenimiento de trampa de grasa' => '150'], 'disp' => '150']);

// Fechas coherentes para el historial pasado: se registran unos días antes del servicio.
foreach (Database::all('SELECT id_solicitud, fecha_preferida FROM solicitud WHERE fecha_preferida < ?', [$dia(0)]) as $s) {
    $f = $s['fecha_preferida'];
    $reg = (new DateTimeImmutable($f))->modify('-3 days')->format('Y-m-d') . ' 09:10:00';
    $asig = (new DateTimeImmutable($f))->modify('-2 days')->format('Y-m-d') . ' 11:00:00';
    $filas = Database::all('SELECT id_historial, id_estado_nuevo FROM historial_estado WHERE id_solicitud = ? ORDER BY id_historial', [$s['id_solicitud']]);
    $horas = [$reg, $asig, $f . ' 08:25:00', $f . ' 10:20:00'];
    foreach ($filas as $k => $h) { Database::update('historial_estado', ['fecha' => $horas[min($k, 3)]], 'id_historial = ?', [$h['id_historial']]); }
    $ult = $horas[min(count($filas) - 1, 3)];
    Database::update('solicitud', ['creado_en' => $reg, 'actualizado_en' => $ult], 'id_solicitud = ?', [$s['id_solicitud']]);
    Database::update('reporte_servicio', ['creado_en' => $f . ' 10:20:00'], 'id_solicitud = ?', [$s['id_solicitud']]);
}

echo "Datos de demostración cargados: " . Database::val('SELECT COUNT(*) FROM cliente') . " clientes, " . Database::val('SELECT COUNT(*) FROM solicitud') . " solicitudes.\n";
echo "Cuentas (clave " . CLAVE . "): admin@demo.green.test, tecnico1@demo.green.test, tecnico2@demo.green.test, elena.vargas@demo.test\n";
