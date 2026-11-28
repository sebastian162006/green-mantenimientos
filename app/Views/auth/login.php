<h1>Iniciar sesión</h1>
<p class="muted">Bienvenido. Ingrese con el correo y la contraseña de su cuenta.</p>
<form method="post" action="/login" novalidate>
  <?= csrf_field() ?>
  <div class="field <?= errores() && isset(errores()['correo']) ? 'tiene-error' : '' ?>">
    <label for="correo">Correo electrónico</label>
    <input type="email" id="correo" name="correo" value="<?= old('correo') ?>" autocomplete="username" required autofocus>
    <?= err('correo') ?>
  </div>
  <div class="field">
    <label for="clave">Contraseña</label>
    <div class="clave-wrap"><input type="password" id="clave" name="clave" autocomplete="current-password" required><button type="button" class="ver" data-ver-clave="clave" aria-controls="clave">Mostrar</button></div>
    <?= err('clave') ?>
  </div>
  <button class="btn full" type="submit">Entrar</button>
</form>
<p class="small" style="margin-top:1rem"><a href="/recuperar">¿Olvidó su contraseña?</a> · <a href="/registro">Crear cuenta de cliente</a></p>
