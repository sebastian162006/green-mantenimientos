<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo ?? 'Acceso') ?> · <?= e(\App\Core\Config::get('app_name')) ?></title>
<meta name="theme-color" content="#14573a">
<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="apple-touch-icon" href="<?= asset('img/apple-touch-icon.png') ?>">
<link rel="stylesheet" href="<?= asset('app.css') ?>">
<script src="<?= asset('tema.js') ?>"></script>
</head>
<body>
<div class="auth">
  <section class="hero">
    <div class="hero-in">
      <div class="brand brand-hero"><img src="<?= asset('img/logo-blanco.png') ?>" alt="Green Mantenimiento · Soluciones Ambientales" width="720" height="229"></div>
      <h1>Cada solicitud, con su estado y su historial.</h1>
      <p class="lead">Pida un servicio, siga su avance y descargue la constancia, todo desde un solo lugar.</p>
      <ul class="ventajas">
        <li><span class="vi" aria-hidden="true">✓</span>Registro completo desde el primer contacto.</li>
        <li><span class="vi" aria-hidden="true">✓</span>El técnico recibe la información del sitio antes de salir.</li>
        <li><span class="vi" aria-hidden="true">✓</span>Constancia del servicio y de la disposición final en PDF.</li>
      </ul>
      <div class="contacto-hero">
        <b><?= e(\App\Core\Config::get('empresa')) ?></b>
        <span><?= e(trim((\App\Core\Config::get('direccion') ? \App\Core\Config::get('direccion') . ' · ' : '') . \App\Core\Config::get('ciudad'))) ?></span>
        <span>Cel. <a href="<?= e(whatsapp_url(\App\Core\Config::get('celular'), 'Hola, quisiera información sobre sus servicios.')) ?>" target="_blank" rel="noopener"><?= e(\App\Core\Config::get('celular')) ?></a> · PBX <a href="<?= e(tel_url(\App\Core\Config::get('pbx'))) ?>"><?= e(\App\Core\Config::get('pbx')) ?></a></span>
      </div>
    </div>
  </section>
  <section class="formu"><?= selector_tema() ?><div class="caja <?= $ancha ?? '' ?>">
    <?php foreach ($flash as $f): ?><div class="alert <?= e($f['tipo']) ?>" role="status"><?= e($f['mensaje']) ?></div><?php endforeach; ?>
    <?= $content ?>
    <p class="pie">Prototipo funcional de trabajo de grado · Corporación Universitaria Remington</p>
  </div></section>
</div>
<script src="<?= asset('app.js') ?>"></script>
</body>
</html>
