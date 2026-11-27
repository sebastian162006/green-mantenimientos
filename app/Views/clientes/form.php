<?php $c = $cliente; $v = fn ($k) => $c ? e($c[$k] ?? '') : ''; ?>
<div class="top"><div><h1><?= e($titulo) ?></h1><p class="muted">Los campos son obligatorios, salvo los apellidos de una empresa.</p></div></div>
<div class="card">
<form method="post" action="<?= e($accion) ?>" novalidate>
  <?= csrf_field() ?>
  <div class="row r3">
    <div class="field"><label for="tipo_cliente">Tipo de cliente</label><select id="tipo_cliente" name="tipo_cliente"><?php foreach (['residencial' => 'Residencial', 'comercial' => 'Comercial'] as $k => $t): ?><option value="<?= $k ?>"<?= selected(old_raw('tipo_cliente', $c['tipo_cliente'] ?? 'residencial'), $k) ?>><?= $t ?></option><?php endforeach; ?></select><?= err('tipo_cliente') ?></div>
    <div class="field"><label for="tipo_documento">Tipo de documento</label><select id="tipo_documento" name="tipo_documento"><?php foreach (['CC' => 'Cédula de ciudadanía', 'NIT' => 'NIT', 'CE' => 'Cédula de extranjería'] as $k => $t): ?><option value="<?= $k ?>"<?= selected(old_raw('tipo_documento', $c['tipo_documento'] ?? 'CC'), $k) ?>><?= $t ?></option><?php endforeach; ?></select><?= err('tipo_documento') ?></div>
    <div class="field"><label for="documento">Número de documento</label><input type="text" id="documento" name="documento" value="<?= old('documento', $c['documento'] ?? '') ?>"><?= err('documento') ?></div>
  </div>
  <div class="row">
    <div class="field"><label for="nombres">Nombres o razón social</label><input type="text" id="nombres" name="nombres" value="<?= old('nombres', $c['nombres'] ?? '') ?>"><?= err('nombres') ?></div>
    <div class="field"><label for="apellidos">Apellidos</label><input type="text" id="apellidos" name="apellidos" value="<?= old('apellidos', $c['apellidos'] ?? '') ?>"><?= err('apellidos') ?></div>
  </div>
  <div class="row">
    <div class="field"><label for="telefono">Teléfono o celular</label><input type="tel" id="telefono" name="telefono" value="<?= old('telefono', $c['telefono'] ?? '') ?>"><?= err('telefono') ?></div>
    <div class="field"><label for="correo">Correo electrónico</label><input type="email" id="correo" name="correo" value="<?= old('correo', $c['correo'] ?? '') ?>"><?= err('correo') ?></div>
  </div>
  <?php if (!$c): ?>
  <div class="field"><label class="chk"><input type="checkbox" name="autoriza_datos" value="1"<?= checked(old_raw('autoriza_datos')) ?>><span>El cliente autorizó a la empresa para tratar sus datos personales con la finalidad de gestionar sus solicitudes (Ley 1581 de 2012).</span></label><?= err('autoriza_datos') ?></div>
  <?php endif; ?>
  <button class="btn" type="submit">Guardar</button>
  <a class="btn sec" href="<?= $c ? '/clientes/' . (int) $c['id_cliente'] : '/clientes' ?>">Cancelar</a>
</form>
</div>
