<?php $rol = $usuario['rol']; $manana = date('Y-m-d'); ?>
<div class="top"><div><h1>Nueva solicitud</h1><p class="muted">Cliente: <b><?= e(nombre_completo($cliente)) ?></b>. Los campos marcados evitan visitas fallidas: dirección exacta, sistema y contacto en el sitio.</p></div></div>
<div class="card">
<form method="post" action="/solicitudes" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="id_cliente" value="<?= (int) $cliente['id_cliente'] ?>">
  <div class="field"><label for="id_ubicacion">Sede donde se presta el servicio</label>
    <select id="id_ubicacion" name="id_ubicacion"><?php foreach ($ubicaciones as $u): ?><option value="<?= (int) $u['id_ubicacion'] ?>"<?= selected(old_raw('id_ubicacion'), $u['id_ubicacion']) ?>><?= e($u['alias'] . ' — ' . $u['direccion'] . ', ' . $u['municipio']) ?></option><?php endforeach; ?></select>
    <?= err('id_ubicacion') ?></div>
  <fieldset><legend>Servicios requeridos</legend>
    <?= err('servicios') ?>
    <?php $sel = array_map('intval', (array) old_raw('servicios', [])); foreach ($servicios as $t): ?>
    <div class="field" style="margin-bottom:.5rem"><label class="chk"><input type="checkbox" name="servicios[]" value="<?= (int) $t['id_tipo_servicio'] ?>"<?= checked(in_array((int) $t['id_tipo_servicio'], $sel, true)) ?>><span><?= e($t['nombre']) ?><?php if (!empty($t['descripcion'])): ?><br><span class="muted small"><?= e($t['descripcion']) ?></span><?php endif; ?></span></label></div>
    <?php endforeach; ?>
  </fieldset>
  <div class="row r3">
    <div class="field"><label for="fecha_preferida">Fecha preferida</label><input type="date" id="fecha_preferida" name="fecha_preferida" min="<?= $manana ?>" value="<?= old('fecha_preferida') ?>"><?= err('fecha_preferida') ?></div>
    <div class="field"><label for="franja">Franja</label><select id="franja" name="franja"><?php foreach (['cualquiera' => 'Cualquiera', 'manana' => 'Mañana', 'tarde' => 'Tarde'] as $k => $t): ?><option value="<?= $k ?>"<?= selected(old_raw('franja', 'cualquiera'), $k) ?>><?= $t ?></option><?php endforeach; ?></select><?= err('franja') ?></div>
    <?php if ($rol === 'administrador'): ?>
    <div class="field"><label for="canal">Canal de la solicitud</label><select id="canal" name="canal"><?php foreach (['telefono' => 'Teléfono', 'whatsapp' => 'WhatsApp', 'presencial' => 'Presencial'] as $k => $t): ?><option value="<?= $k ?>"<?= selected(old_raw('canal', 'telefono'), $k) ?>><?= $t ?></option><?php endforeach; ?></select><?= err('canal') ?></div>
    <?php endif; ?>
  </div>
  <div class="row">
    <div class="field"><label for="contacto_nombre">Quién recibe al técnico</label><input type="text" id="contacto_nombre" name="contacto_nombre" value="<?= old('contacto_nombre', nombre_completo($cliente)) ?>"><?= err('contacto_nombre') ?></div>
    <div class="field"><label for="contacto_telefono">Teléfono de esa persona</label><input type="tel" id="contacto_telefono" name="contacto_telefono" value="<?= old('contacto_telefono', $cliente['telefono']) ?>"><?= err('contacto_telefono') ?></div>
  </div>
  <div class="field"><label for="descripcion">Observaciones para el técnico</label><textarea id="descripcion" name="descripcion" rows="3" maxlength="500" placeholder="Acceso, horarios, perros, tapa difícil de abrir…"><?= old('descripcion') ?></textarea><?= err('descripcion') ?></div>
  <button class="btn" type="submit">Registrar solicitud</button> <a class="btn sec" href="/solicitudes">Cancelar</a>
</form>
</div>
