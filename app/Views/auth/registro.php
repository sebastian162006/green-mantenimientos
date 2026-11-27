<?php $ancha = 'ancha'; ?>
<h1>Crear cuenta de cliente</h1>
<p class="muted">Con su cuenta podrá pedir servicios, seguir su estado y consultar su historial.</p>
<form method="post" action="/registro" novalidate>
  <?= csrf_field() ?>
  <div class="row">
    <div class="field"><label for="tipo_cliente">Tipo de cliente</label>
      <select id="tipo_cliente" name="tipo_cliente"><option value="residencial"<?= selected(old_raw('tipo_cliente'), 'residencial') ?>>Residencial</option><option value="comercial"<?= selected(old_raw('tipo_cliente'), 'comercial') ?>>Comercial</option></select><?= err('tipo_cliente') ?></div>
    <div class="field"><label for="tipo_documento">Tipo de documento</label>
      <select id="tipo_documento" name="tipo_documento"><?php foreach (['CC' => 'Cédula de ciudadanía', 'NIT' => 'NIT', 'CE' => 'Cédula de extranjería'] as $k => $v): ?><option value="<?= $k ?>"<?= selected(old_raw('tipo_documento'), $k) ?>><?= $v ?></option><?php endforeach; ?></select><?= err('tipo_documento') ?></div>
  </div>
  <div class="row">
    <div class="field"><label for="documento">Número de documento</label><input type="text" id="documento" name="documento" value="<?= old('documento') ?>" required><?= err('documento') ?></div>
    <div class="field"><label for="telefono">Teléfono o celular</label><input type="tel" id="telefono" name="telefono" value="<?= old('telefono') ?>" required><?= err('telefono') ?></div>
  </div>
  <div class="row">
    <div class="field"><label for="nombres">Nombres o razón social</label><input type="text" id="nombres" name="nombres" value="<?= old('nombres') ?>" required><?= err('nombres') ?></div>
    <div class="field"><label for="apellidos">Apellidos</label><input type="text" id="apellidos" name="apellidos" value="<?= old('apellidos') ?>"><?= err('apellidos') ?></div>
  </div>
  <div class="field"><label for="correo">Correo electrónico</label><input type="email" id="correo" name="correo" value="<?= old('correo') ?>" autocomplete="username" required><?= err('correo') ?></div>
  <div class="row">
    <div class="field"><label for="clave">Contraseña</label><input type="password" id="clave" name="clave" autocomplete="new-password" required><span class="ayuda">Mínimo 8 caracteres, con mayúscula, minúscula y número.</span><?= err('clave') ?></div>
    <div class="field"><label for="clave2">Confirmar contraseña</label><input type="password" id="clave2" name="clave2" autocomplete="new-password" required><?= err('clave2') ?></div>
  </div>
  <div class="field"><label class="chk"><input type="checkbox" name="autoriza_datos" value="1"<?= checked(old_raw('autoriza_datos')) ?>><span>Autorizo a Green Mantenimientos &amp; Servicios Ambientales S.A.S. para tratar mis datos personales con la finalidad de gestionar mis solicitudes de servicio (Ley 1581 de 2012).</span></label><?= err('autoriza_datos') ?></div>
  <button class="btn full" type="submit">Crear cuenta</button>
</form>
<p class="small" style="margin-top:1rem">¿Ya tiene cuenta? <a href="/login">Iniciar sesión</a></p>
