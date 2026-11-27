<h1>Recuperar contraseña</h1>
<p class="muted">Escriba el correo de su cuenta. Si existe, recibirá un enlace para crear una contraseña nueva.</p>
<form method="post" action="/recuperar" novalidate>
  <?= csrf_field() ?>
  <div class="field"><label for="correo">Correo electrónico</label><input type="email" id="correo" name="correo" value="<?= old('correo') ?>" required autofocus><?= err('correo') ?></div>
  <button class="btn full" type="submit">Enviar enlace</button>
</form>
<p class="small" style="margin-top:1rem"><a href="/login">Volver a iniciar sesión</a></p>
