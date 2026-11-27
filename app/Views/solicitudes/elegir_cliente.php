<div class="top"><div><h1>Nueva solicitud</h1><p class="muted">Paso 1 de 2: elija el cliente que llama o escribe.</p></div></div>
<div class="card">
<?php if (!$clientes): ?><div class="vacio">No hay clientes activos. <a href="/clientes/nuevo">Registre el primero</a>.</div><?php else: ?>
<form method="get" action="/solicitudes/nueva">
  <div class="field"><label for="cliente">Cliente</label><select id="cliente" name="cliente" required><option value="">Seleccione…</option>
    <?php foreach ($clientes as $c): ?><option value="<?= (int) $c['id_cliente'] ?>"><?= e(nombre_completo($c)) ?> — <?= e($c['documento']) ?></option><?php endforeach; ?></select></div>
  <button class="btn" type="submit">Continuar</button> <a class="btn sec" href="/clientes/nuevo">Registrar cliente nuevo</a>
</form>
<?php endif; ?>
</div>
