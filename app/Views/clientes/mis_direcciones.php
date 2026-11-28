<div class="top"><div><h1>Mis direcciones</h1><p class="muted">Sedes y sistemas registrados para sus servicios.</p></div><div class="acc"><a class="btn" href="/mis-direcciones/nueva">+ Agregar sede</a></div></div>
<?php if (!$ubicaciones): ?><div class="card vacio">Todavía no tiene sedes. Agregue la primera para poder pedir un servicio.</div><?php endif; ?>
<?php foreach ($ubicaciones as $u): ?>
<div class="card">
  <h2><?= e($u['alias']) ?> <span class="muted" style="font-weight:400">· <?= e($u['municipio']) ?></span></h2>
  <p><?= e($u['direccion']) ?><?= $u['referencia'] ? ' <span class="muted">(' . e($u['referencia']) . ')</span>' : '' ?><br><span class="muted small">Contacto: <?= e($u['contacto_nombre']) ?> · <?= e($u['contacto_telefono']) ?></span></p>
  <?php foreach ($u['sistemas'] as $s): ?><span class="chip"><?= e($s['tipo']) ?> × <?= (int) $s['cantidad'] ?><?= $s['capacidad_m3'] ? ' · ' . e(capacidad_texto($s['capacidad_m3'], $s['capacidad_unidad'] ?? 'm3')) : '' ?></span><?php endforeach; ?>
</div>
<?php endforeach; ?>
