<div class="top"><div><h1>Nueva sede</h1><p class="muted">Cliente: <?= e(nombre_completo($cliente)) ?>. Registre la dirección exacta y el sistema que se atenderá: el técnico recibe estos datos antes de salir.</p></div></div>
<div class="card">
<form method="post" action="<?= e($accion) ?>" novalidate>
  <?= csrf_field() ?>
  <div class="row">
    <div class="field"><label for="alias">Nombre de la sede</label><input type="text" id="alias" name="alias" value="<?= old('alias') ?>" placeholder="Casa, Local principal, Finca…"><?= err('alias') ?></div>
    <div class="field"><label for="id_municipio">Municipio</label><select id="id_municipio" name="id_municipio"><option value="">Seleccione…</option><?php foreach ($municipios as $m): ?><option value="<?= (int) $m['id_municipio'] ?>"<?= selected(old_raw('id_municipio'), $m['id_municipio']) ?>><?= e($m['nombre']) ?></option><?php endforeach; ?></select><?= err('id_municipio') ?></div>
  </div>
  <div class="row">
    <div class="field"><label for="direccion">Dirección exacta</label><input type="text" id="direccion" name="direccion" value="<?= old('direccion') ?>" placeholder="Calle, número, barrio o vereda"><?= err('direccion') ?></div>
    <div class="field"><label for="referencia">Punto de referencia</label><input type="text" id="referencia" name="referencia" value="<?= old('referencia') ?>" placeholder="Opcional"><?= err('referencia') ?></div>
  </div>
  <div class="row">
    <div class="field"><label for="contacto_nombre">Persona de contacto en el sitio</label><input type="text" id="contacto_nombre" name="contacto_nombre" value="<?= old('contacto_nombre') ?>"><?= err('contacto_nombre') ?></div>
    <div class="field"><label for="contacto_telefono">Teléfono de contacto</label><input type="tel" id="contacto_telefono" name="contacto_telefono" value="<?= old('contacto_telefono') ?>"><?= err('contacto_telefono') ?></div>
  </div>
  <h2 style="margin-top:.6rem">Sistemas que se atienden en esta sede</h2>
  <?= err('sis_tipo_0') ?>
  <?php $oldT = old_raw('sis_tipo', []); $oldC = old_raw('sis_cant', []); $oldK = old_raw('sis_cap', []); $oldU = old_raw('sis_cap_uni', []); $oldD = old_raw('sis_desc', []);
  for ($i = 0; $i < 3; $i++): ?>
  <fieldset><legend>Sistema <?= $i + 1 ?><?= $i === 0 ? '' : ' (opcional)' ?></legend>
    <div class="row r4">
      <div class="field"><label for="sis_tipo_<?= $i ?>">Tipo</label><select id="sis_tipo_<?= $i ?>" name="sis_tipo[]"><option value="">—</option><?php foreach ($tiposSistema as $t): ?><option value="<?= (int) $t['id_tipo_sistema'] ?>"<?= selected($oldT[$i] ?? '', $t['id_tipo_sistema']) ?>><?= e($t['nombre']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="sis_cant_<?= $i ?>">Cantidad</label><input type="number" min="1" id="sis_cant_<?= $i ?>" name="sis_cant[]" value="<?= e($oldC[$i] ?? '1') ?>"><?= err('sis_cant_' . $i) ?></div>
      <div class="field"><label for="sis_cap_<?= $i ?>">Capacidad</label><div class="cap-wrap"><input type="text" inputmode="decimal" id="sis_cap_<?= $i ?>" name="sis_cap[]" value="<?= e($oldK[$i] ?? '') ?>" placeholder="Ej. 4,5"><select name="sis_cap_uni[]" aria-label="Unidad de la capacidad <?= $i + 1 ?>"><option value="m3"<?= selected($oldU[$i] ?? 'm3', 'm3') ?>>m³</option><option value="L"<?= selected($oldU[$i] ?? 'm3', 'L') ?>>L</option></select></div><small class="muted">Desde 100 litros (0,1 m³)</small><?= err('sis_cap_' . $i) ?></div>
      <div class="field"><label for="sis_desc_<?= $i ?>">Descripción</label><input type="text" id="sis_desc_<?= $i ?>" name="sis_desc[]" value="<?= e($oldD[$i] ?? '') ?>" placeholder="Ubicación del pozo, etc."></div>
    </div>
  </fieldset>
  <?php endfor; ?>
  <button class="btn" type="submit">Guardar sede</button>
  <a class="btn sec" href="<?= $usuario['rol'] === 'cliente' ? '/mis-direcciones' : '/clientes/' . (int) $cliente['id_cliente'] ?>">Cancelar</a>
</form>
</div>
