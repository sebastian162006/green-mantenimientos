<div class="top">
  <div><h1><?= e(nombre_completo($cliente)) ?></h1>
    <p class="muted"><?= e(ucfirst($cliente['tipo_cliente'])) ?> · <span class="badge <?= $cliente['activo'] ? 'st-fin' : 'st-canc' ?>"><?= $cliente['activo'] ? 'Activo' : 'Inactivo' ?></span></p></div>
  <div class="acc">
    <?php if ($cliente['activo']): ?><a class="btn" href="/solicitudes/nueva?cliente=<?= (int) $cliente['id_cliente'] ?>">+ Nueva solicitud</a><?php endif; ?>
    <a class="btn sec" href="/clientes/<?= (int) $cliente['id_cliente'] ?>/editar">Editar</a>
    <form method="post" action="/clientes/<?= (int) $cliente['id_cliente'] ?>/estado" data-confirmar="<?= $cliente['activo'] ? '¿Inactivar este cliente? Su historial se conserva.' : '¿Reactivar este cliente?' ?>" style="display:inline"><?= csrf_field() ?><button class="btn peligro" type="submit"><?= $cliente['activo'] ? 'Inactivar' : 'Reactivar' ?></button></form>
  </div>
</div>
<div class="grid g-main">
  <div>
    <div class="card">
      <h2>Sedes y sistemas</h2>
      <?php if (!$ubicaciones): ?><div class="vacio">Este cliente aún no tiene sedes registradas.</div><?php endif; ?>
      <?php foreach ($ubicaciones as $u): ?>
        <div style="padding:.7rem 0;border-bottom:1px solid var(--borde2)">
          <b><?= e($u['alias']) ?></b> <span class="muted">· <?= e($u['municipio']) ?></span><br>
          <?= e($u['direccion']) ?><?= $u['referencia'] ? ' <span class="muted small">(' . e($u['referencia']) . ')</span>' : '' ?><br>
          <span class="small muted">Contacto: <?= e($u['contacto_nombre']) ?> · <?= e($u['contacto_telefono']) ?></span><br>
          <?php foreach ($u['sistemas'] as $s): ?><span class="chip"><?= e($s['tipo']) ?> × <?= (int) $s['cantidad'] ?><?= $s['capacidad_m3'] ? ' · ' . e(capacidad_texto($s['capacidad_m3'], $s['capacidad_unidad'] ?? 'm3')) : '' ?></span><?php endforeach; ?>
        </div>
      <?php endforeach; ?>
      <p style="margin-top:1rem"><a class="btn sec sm" href="/clientes/<?= (int) $cliente['id_cliente'] ?>/ubicaciones/nueva">+ Agregar sede</a></p>
    </div>
    <div class="card">
      <h2>Últimas solicitudes</h2>
      <?php if (!$solicitudes): ?><div class="vacio">Sin solicitudes todavía.</div><?php else: ?>
      <div class="tabla-wrap"><table><thead><tr><th>Número</th><th>Servicio</th><th>Fecha</th><th>Estado</th></tr></thead><tbody>
        <?php foreach ($solicitudes as $r): ?><tr><td class="num"><a href="/solicitudes/<?= (int) $r['id_solicitud'] ?>"><b><?= e($r['numero']) ?></b></a></td><td><?= e(implode(', ', $r['servicios'])) ?></td><td class="num"><?= e(fecha_es($r['fecha_preferida'])) ?></td><td><span class="badge <?= estado_clase($r['estado']) ?>"><?= e($r['estado']) ?></span></td></tr><?php endforeach; ?>
      </tbody></table></div>
      <p><a href="/clientes/<?= (int) $cliente['id_cliente'] ?>/historial">Ver historial completo →</a></p>
      <?php endif; ?>
    </div>
  </div>
  <div class="card">
    <h2>Datos de contacto</h2>
    <dl class="dl">
      <dt>Documento</dt><dd><?= e($cliente['tipo_documento'] . ' ' . $cliente['documento']) ?></dd>
      <dt>Teléfono</dt><dd><?= e($cliente['telefono']) ?></dd>
      <dt>Correo</dt><dd><?= e($cliente['correo']) ?></dd>
      <dt>Último servicio</dt><dd><?= $ultimo ? e(fecha_es($ultimo)) : 'Sin servicios finalizados' ?></dd>
      <dt>Autorización de datos</dt><dd><?= $cliente['autoriza_datos'] ? 'Sí, ' . e(fecha_es($cliente['fecha_autorizacion'])) : 'No registrada' ?></dd>
    </dl>
  </div>
</div>
