<h1>Nueva contraseña</h1>
<form method="post" action="/restablecer" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="token" value="<?= e($token) ?>">
  <div class="field"><label for="clave">Nueva contraseña</label><input type="password" id="clave" name="clave" autocomplete="new-password" required><span class="ayuda">Mínimo 8 caracteres, con mayúscula, minúscula y número.</span><?= err('clave') ?></div>
  <div class="field"><label for="clave2">Confirmar contraseña</label><input type="password" id="clave2" name="clave2" autocomplete="new-password" required><?= err('clave2') ?></div>
  <button class="btn full" type="submit">Guardar contraseña</button>
</form>
