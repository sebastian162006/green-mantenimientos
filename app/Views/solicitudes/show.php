<?php $rol = $usuario['rol']; $est = $s['estado']; ?>
<div class="top">
  <div><h1><?= e($s['numero']) ?> <span class="badge <?= estado_clase($est) ?>" style="vertical-align:middle"><?= e($est) ?></span></h1>
    <p class="muted">Registrada el <?= e(fecha_es($s['creado_en'], true)) ?> · canal <?= e(canal_texto($s['canal'])) ?></p></div>
  <div class="acc">
    <?php if ($est === 'Finalizada'): ?><a class="btn" href="/solicitudes/<?= (int) $s['id_solicitud'] ?>/constancia.pdf">Descargar constancia PDF</a><?php endif; ?>
    <?php if ($rol === 'tecnico' && $est === 'Asignada'): ?>
      <form method="post" action="/solicitudes/<?= (int) $s['id_solicitud'] ?>/iniciar" style="display:inline"><?= csrf_field() ?><button class="btn" type="submit">Iniciar servicio</button></form>
    <?php endif; ?>
    <?php if ($rol === 'tecnico' && $est === 'En ejecución'): ?><a class="btn" href="/solicitudes/<?= (int) $s['id_solicitud'] ?>/reporte">Diligenciar reporte</a><?php endif; ?>
  </div>
</div>
<div class="grid g-main">
  <div>
    <div class="card">
      <h2>Servicio solicitado</h2>
      <?php foreach ($s['items'] as $it): ?>
        <p style="margin:.2rem 0"><b><?= e($it['servicio']) ?></b><?php if ($it['sistema_tipo']): ?> <span class="chip"><?= e($it['sistema_tipo']) ?> × <?= (int) $it['sistema_cantidad'] ?><?= $it['capacidad_m3'] ? ' · ' . e(num_es($it['capacidad_m3'])) . ' m³' : '' ?></span><?php endif; ?></p>
      <?php endforeach; ?>
      <dl class="dl" style="margin-top:1rem">
        <dt>Fecha preferida</dt><dd><?= e(fecha_es($s['fecha_preferida'])) ?> · <?= e(['manana' => 'mañana', 'tarde' => 'tarde', 'cualquiera' => 'cualquier hora'][$s['franja']] ?? $s['franja']) ?></dd>
        <dt>Fecha programada</dt><dd><?= $s['fecha_programada'] ? e(fecha_es($s['fecha_programada'])) : 'Pendiente de asignación' ?></dd>
        <dt>Técnico</dt><dd><?= $s['tec_nombres'] ? e(trim($s['tec_nombres'] . ' ' . $s['tec_apellidos'])) : 'Sin asignar' ?></dd>
        <?php if ($s['descripcion']): ?><dt>Observaciones</dt><dd><?= e($s['descripcion']) ?></dd><?php endif; ?>
      </dl>
    </div>
    <div class="card">
      <h2>Sitio del servicio</h2>
      <dl class="dl">
        <dt>Cliente</dt><dd><?= e(nombre_completo(['nombres' => $s['cli_nombres'], 'apellidos' => $s['cli_apellidos']])) ?></dd>
        <dt>Sede</dt><dd><?= e($s['sede']) ?> · <?= e($s['municipio']) ?></dd>
        <dt>Dirección</dt><dd><?= e($s['direccion']) ?><?= $s['referencia'] ? '<br><span class="muted small">' . e($s['referencia']) . '</span>' : '' ?></dd>
        <dt>Contacto en sitio</dt><dd><?= e($s['contacto_nombre']) ?> · <a href="tel:<?= e($s['contacto_telefono']) ?>"><?= e($s['contacto_telefono']) ?></a></dd>
      </dl>
    </div>
    <?php if ($reporte): ?>
    <div class="card">
      <h2>Reporte del servicio</h2>
      <dl class="dl">
        <dt>Ejecutado</dt><dd><?= e(fecha_es($reporte['fecha_ejecucion'])) ?>, de <?= e(substr($reporte['hora_inicio'], 0, 5)) ?> a <?= e(substr($reporte['hora_fin'], 0, 5)) ?></dd>
        <dt>Técnico</dt><dd><?= e(trim($reporte['tec_nombres'] . ' ' . $reporte['tec_apellidos'])) ?></dd>
        <dt>Recibido por</dt><dd><?= e($reporte['recibido_por']) ?> (<?= e($reporte['documento_recibe']) ?>)</dd>
        <?php if ($reporte['placa']): ?><dt>Vehículo</dt><dd><?= e($reporte['placa']) ?><?= $reporte['conductor'] ? ' · ' . e($reporte['conductor']) : '' ?></dd><?php endif; ?>
        <dt>Código constancia</dt><dd class="num"><?= e($reporte['codigo_verificacion']) ?></dd>
      </dl>
      <div class="tabla-wrap" style="margin-top:.8rem"><table><thead><tr><th>Servicio</th><th class="right">Cantidad</th></tr></thead><tbody>
        <?php foreach ($reporte['cantidades'] as $q): ?><tr><td><?= e($q['servicio']) ?></td><td class="num right"><?= e(num_es($q['cantidad'])) ?> <?= e(unidad_texto($q['unidad'])) ?></td></tr><?php endforeach; ?>
      </tbody></table></div>
      <?php if ($reporte['disposiciones']): ?>
      <h3 style="margin-top:1rem">Disposición final</h3>
      <div class="tabla-wrap"><table><thead><tr><th>Sitio</th><th>Control</th><th>Fecha y hora</th><th>Residuo</th><th class="right">Cantidad</th></tr></thead><tbody>
        <?php foreach ($reporte['disposiciones'] as $x): ?><tr><td><?= e($x['sitio']) ?></td><td class="num"><?= e($x['numero_control']) ?></td><td class="num"><?= e(fecha_es($x['fecha_hora'], true)) ?></td><td><?= e($x['tipo_residuo']) ?></td><td class="num right"><?= e(num_es($x['cantidad'])) ?> <?= e(unidad_texto($x['unidad'])) ?></td></tr><?php endforeach; ?>
      </tbody></table></div>
      <?php endif; ?>
      <?php if ($reporte['observaciones']): ?><p class="muted" style="margin-top:.8rem"><?= e($reporte['observaciones']) ?></p><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
  <div>
    <?php if ($rol === 'administrador' && in_array($est, ['Registrada', 'Asignada'], true)): ?>
    <div class="card">
      <h2><?= $est === 'Registrada' ? 'Asignar técnico' : 'Reasignar técnico' ?></h2>
      <form method="post" action="/solicitudes/<?= (int) $s['id_solicitud'] ?>/asignar" novalidate>
        <?= csrf_field() ?>
        <div class="field"><label for="id_tecnico">Técnico</label><select id="id_tecnico" name="id_tecnico"><option value="">Seleccione…</option><?php foreach ($tecnicos as $t): ?><option value="<?= (int) $t['id_empleado'] ?>"<?= selected(old_raw('id_tecnico', $s['id_tecnico']), $t['id_empleado']) ?>><?= e(nombre_completo($t)) ?></option><?php endforeach; ?></select><?= err('id_tecnico') ?></div>
        <div class="field"><label for="fecha_programada">Fecha programada</label><input type="date" id="fecha_programada" name="fecha_programada" min="<?= date('Y-m-d') ?>" value="<?= old('fecha_programada', $s['fecha_programada'] ?: $s['fecha_preferida']) ?>"><?= err('fecha_programada') ?></div>
        <div class="field"><label for="obs_asig">Nota (opcional)</label><input type="text" id="obs_asig" name="observacion" maxlength="200" value="<?= old('observacion') ?>"></div>
        <button class="btn" type="submit">Asignar</button>
      </form>
    </div>
    <?php endif; ?>
    <?php if (in_array('Cancelada', $destinos, true)): ?>
    <div class="card">
      <h2>Cancelar solicitud</h2>
      <form method="post" action="/solicitudes/<?= (int) $s['id_solicitud'] ?>/cancelar" data-confirmar="¿Cancelar esta solicitud? Quedará en el historial.">
        <?= csrf_field() ?>
        <div class="field"><label for="obs_canc">Motivo</label><input type="text" id="obs_canc" name="observacion" maxlength="200" value="<?= old('observacion') ?>"><?= err('observacion') ?></div>
        <button class="btn peligro" type="submit">Cancelar solicitud</button>
      </form>
    </div>
    <?php endif; ?>
    <div class="card">
      <h2>Historial de estados</h2>
      <ul class="timeline">
        <?php foreach ($historial as $h): ?>
        <li<?= $h['estado_nuevo'] === 'Cancelada' ? ' class="canc"' : '' ?>><b><?= e($h['estado_nuevo']) ?></b><time><?= e(fecha_es($h['fecha'], true)) ?> · <?= e(rol_texto($h['rol'])) ?></time><?php if ($h['observacion']): ?><span class="small muted"><?= e($h['observacion']) ?></span><?php endif; ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>
