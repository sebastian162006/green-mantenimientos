<?php $x = $emp; ?>
<div class="top"><div><h1><?= e($titulo) ?></h1></div></div>
<div class="card">
<form method="post" action="<?= e($accion) ?>" novalidate>
  <?= csrf_field() ?>
  <div class="row">
    <div class="field"><label for="nombres">Nombres</label><input type="text" id="nombres" name="nombres" value="<?= old('nombres', $x['nombres'] ?? '') ?>"><?= err('nombres') ?></div>
    <div class="field"><label for="apellidos">Apellidos</label><input type="text" id="apellidos" name="apellidos" value="<?= old('apellidos', $x['apellidos'] ?? '') ?>"><?= err('apellidos') ?></div>
  </div>
  <div class="row r3">
    <div class="field"><label for="documento">Documento</label><input type="text" id="documento" name="documento" value="<?= old('documento', $x['documento'] ?? '') ?>"><?= err('documento') ?></div>
    <div class="field"><label for="telefono">Teléfono</label><input type="tel" id="telefono" name="telefono" value="<?= old('telefono', $x['telefono'] ?? '') ?>"><?= err('telefono') ?></div>
    <div class="field"><label for="id_tipo_empleado">Cargo</label><select id="id_tipo_empleado" name="id_tipo_empleado"><?php foreach ($tipos as $t): ?><option value="<?= (int) $t['id_tipo_empleado'] ?>"<?= selected(old_raw('id_tipo_empleado', $x['id_tipo_empleado'] ?? ''), $t['id_tipo_empleado']) ?>><?= e($t['nombre']) ?></option><?php endforeach; ?></select><?= err('id_tipo_empleado') ?></div>
  </div>
  <div class="field"><label for="correo">Correo electrónico</label><input type="email" id="correo" name="correo" value="<?= old('correo', $x['correo'] ?? '') ?>"><?= err('correo') ?></div>
  <?php if (!$x): ?>
  <fieldset><legend>Acceso al sistema</legend>
    <div class="field"><label class="chk"><input type="checkbox" name="crear_acceso" value="1"<?= checked(old_raw('crear_acceso')) ?>><span>Crear una cuenta con este correo. Los técnicos ven solo sus servicios; los demás cargos tienen permisos de administración.</span></label></div>
    <div class="field"><label for="clave_temporal">Contraseña temporal</label><input type="password" id="clave_temporal" name="clave_temporal" autocomplete="new-password"><span class="ayuda">Mínimo 8 caracteres, con mayúscula, minúscula y número.</span><?= err('clave_temporal') ?></div>
  </fieldset>
  <?php endif; ?>
  <button class="btn" type="submit">Guardar</button> <a class="btn sec" href="/empleados">Cancelar</a>
</form>
</div>
