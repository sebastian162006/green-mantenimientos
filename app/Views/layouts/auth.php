<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo ?? 'Acceso') ?> · Green Solicitudes</title>
<link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<div class="auth">
  <section class="hero">
    <div class="brand" style="margin-bottom:2rem"><span class="logo">G</span><span><b>Green Solicitudes</b><span>Mantenimientos &amp; Servicios Ambientales</span></span></div>
    <h1>Cada solicitud, con su estado y su historial.</h1>
    <p>Pida un servicio, siga su avance y descargue la constancia, todo desde un solo lugar.</p>
    <ul>
      <li>Registro completo desde el primer contacto.</li>
      <li>El técnico recibe la información del sitio antes de salir.</li>
      <li>Constancia del servicio y de la disposición final en PDF.</li>
    </ul>
  </section>
  <section class="formu"><div class="caja <?= $ancha ?? '' ?>">
    <?php foreach ($flash as $f): ?><div class="alert <?= e($f['tipo']) ?>" role="status"><?= e($f['mensaje']) ?></div><?php endforeach; ?>
    <?= $content ?>
    <p class="pie">Prototipo funcional de trabajo de grado · Corporación Universitaria Remington</p>
  </div></section>
</div>
<script src="/assets/app.js"></script>
</body>
</html>
