<?php $rol = $usuario['rol']; $manana = date('Y-m-d'); ?>
<div class="top"><div><h1>Nueva solicitud</h1><p class="muted">Cliente: <b><?= e(nombre_completo($cliente)) ?></b>. Los campos marcados evitan visitas fallidas: dirección exacta, sistema y contacto en el sitio.</p></div></div>
<div class="card">
<form method="post" action="/solicitudes" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="id_cliente" value="<?= (int) $cliente['id_cliente'] ?>">
  <div class="field"><label for="id_ubicacion">Sede donde se presta el servicio</label>
    <select id="id_ubicacion" name="id_ubicacion"><?php foreach ($ubicaciones as $u): ?><option value="<?= (int) $u['id_ubicacion'] ?>"<?= selected(old_raw('id_ubicacion'), $u['id_ubicacion']) ?>><?= e($u['alias'] . ' — ' . $u['direccion'] . ', ' . $u['municipio']) ?></option><?php endforeach; ?></select>
    <?= err('id_ubicacion') ?></div>
  <div class="field"><span class="lbl">Servicios requeridos</span>
    <?= err('servicios') ?>
    <div class="servicios-grid">
    <?php
    $iconos = [
      1 => '<ellipse cx="12" cy="6" rx="7" ry="3"/><path d="M5 6v12c0 1.7 3.1 3 7 3s7-1.3 7-3V6"/><path d="M5 12c0 1.7 3.1 3 7 3s7-1.3 7-3"/>',
      2 => '<path d="M12 3s6 6.2 6 10.5A6 6 0 0 1 6 13.5C6 9.2 12 3 12 3z"/><path d="M9.5 14.5a2.6 2.6 0 0 0 2.5 2.5"/>',
      3 => '<path d="M4 6h16v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1z"/><path d="M4 12c2.2 2 4-2 8 0s5.8 2 8 0"/><path d="M9 3h6v3H9z"/>',
      4 => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.1L3 17.7 6.3 21l6.3-6.3a4 4 0 0 0 5.1-5.4l-2.6 2.6-2.4-.6-.6-2.4z"/>',
    ];
    $sel = array_map('intval', (array) old_raw('servicios', [])); foreach ($servicios as $t): $idS = (int) $t['id_tipo_servicio']; ?>
    <label class="servicio-op"><input type="checkbox" name="servicios[]" value="<?= $idS ?>"<?= checked(in_array($idS, $sel, true)) ?>>
      <span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $iconos[$idS] ?? $iconos[4] ?></svg></span>
      <span><b><?= e($t['nombre']) ?></b><?php if (!empty($t['descripcion'])): ?><span class="desc"><?= e($t['descripcion']) ?></span><?php endif; ?></span>
      <span class="tick" aria-hidden="true">✓</span></label>
    <?php endforeach; ?>
    </div>
  </div>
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
