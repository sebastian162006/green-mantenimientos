<?php
$rol = $usuario['rol'];
$ruta = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$ico = [
  'inicio' => '<path d="M3 11l9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
  'lista' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
  'mas' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
  'gente' => '<path d="M17 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M21 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
  'llave' => '<rect x="3" y="3" width="18" height="18" rx="3"/><path d="M8 12h8M12 8v8"/>',
  'pin' => '<path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
  'carga' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M9 14h6M9 17h4"/>',
];
$menu = match ($rol) {
  'administrador' => [['/', 'Inicio', 'inicio'], ['/solicitudes', 'Solicitudes', 'lista'], ['/solicitudes/nueva', 'Nueva solicitud', 'mas'], ['/clientes', 'Clientes', 'gente'], ['/empleados', 'Empleados', 'llave']],
  'tecnico' => [['/', 'Inicio', 'inicio'], ['/solicitudes', 'Mis servicios', 'carga']],
  default => [['/', 'Inicio', 'inicio'], ['/solicitudes', 'Mis solicitudes', 'lista'], ['/solicitudes/nueva', 'Nueva solicitud', 'mas'], ['/mis-direcciones', 'Mis direcciones', 'pin']],
};
$activo = function (string $href) use ($ruta): bool {
  if ($href === '/') return $ruta === '/';
  if ($href === '/solicitudes') return $ruta === '/solicitudes' || (str_starts_with($ruta, '/solicitudes/') && $ruta !== '/solicitudes/nueva');
  return $ruta === $href || str_starts_with($ruta, $href . '/');
};
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo ?? 'Inicio') ?> · <?= e(\App\Core\Config::get('app_name')) ?></title>
<meta name="theme-color" content="#14573a">
<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="apple-touch-icon" href="<?= asset('img/apple-touch-icon.png') ?>">
<link rel="stylesheet" href="<?= asset('app.css') ?>">
<script src="<?= asset('tema.js') ?>"></script>
</head>
<body>
<div class="app">
  <aside class="side">
    <a class="brand" href="/" aria-label="Green Mantenimiento, soluciones ambientales. Ir al inicio"><img src="<?= asset('img/logo-blanco.png') ?>" alt="Green Mantenimiento · Soluciones Ambientales" width="720" height="229"></a>
    <input type="checkbox" id="menu" class="menu-chk" aria-label="Abrir menú">
    <label for="menu" class="burger" aria-hidden="true">☰ Menú</label>
    <nav class="nav" aria-label="Navegación principal">
      <?php foreach ($menu as [$href, $texto, $i]): ?>
        <a href="<?= e($href) ?>" class="<?= $activo($href) ? 'on' : '' ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><?= $ico[$i] ?></svg><?= e($texto) ?></a>
      <?php endforeach; ?>
    </nav>
    <?php if ($rol === 'cliente'): ?>
    <div class="ayuda-lateral">
      <b>¿Necesita ayuda?</b>
      <span>Línea de atención</span><b class="tel-ayuda"><?= e(\App\Core\Config::get('pbx')) ?></b>
      <a class="btn sec sm full" href="<?= e(tel_url(\App\Core\Config::get('pbx'))) ?>">Llamar</a>
      <a class="btn sec sm full" href="<?= e(whatsapp_url(\App\Core\Config::get('celular'), 'Hola, necesito ayuda con una solicitud de servicio.')) ?>" target="_blank" rel="noopener">WhatsApp</a>
    </div>
    <?php endif; ?>
    <div class="yo">
      <div class="yo-fila"><span class="avatar" aria-hidden="true"><?= e(iniciales($usuario)) ?></span><span><b><?= e(nombre_completo($usuario) ?: $usuario['correo']) ?></b><small><?= e(rol_texto($rol)) ?></small></span></div>
      <small class="correo"><?= e($usuario['correo']) ?></small>
      <?= selector_tema() ?>
      <form method="post" action="/logout"><?= csrf_field() ?><button class="btn sec sm full" type="submit">Cerrar sesión</button></form>
    </div>
  </aside>
  <main class="main" id="contenido">
    <?php foreach ($flash as $f): ?>
      <div class="alert <?= e($f['tipo']) ?>" role="status"><?= e($f['mensaje']) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
  </main>
</div>
<script src="<?= asset('app.js') ?>"></script>
</body>
</html>
