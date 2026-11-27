<div class="top"><div><h1>Historial de servicios</h1><p class="muted"><?= e(nombre_completo($cliente)) ?></p></div><div class="acc"><a class="btn sec" href="/clientes/<?= (int) $cliente['id_cliente'] ?>">← Volver al cliente</a></div></div>
<div class="card">
<?php if (!$solicitudes): ?><div class="vacio">Este cliente no tiene solicitudes registradas.</div><?php else: ?>
<div class="tabla-wrap"><table>
  <thead><tr><th>Número</th><th>Sede</th><th>Servicios</th><th>Fecha</th><th>Técnico</th><th>Estado</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($solicitudes as $r): ?>
    <tr>
      <td class="num"><a href="/solicitudes/<?= (int) $r['id_solicitud'] ?>"><b><?= e($r['numero']) ?></b></a></td>
      <td><?= e($r['sede']) ?></td>
      <td><?= e(implode(', ', $r['servicios'])) ?></td>
      <td class="num"><?= e(fecha_es($r['fecha_programada'] ?: $r['fecha_preferida'])) ?></td>
      <td><?= $r['tec_nombres'] ? e(trim($r['tec_nombres'] . ' ' . $r['tec_apellidos'])) : '—' ?></td>
      <td><span class="badge <?= estado_clase($r['estado']) ?>"><?= e($r['estado']) ?></span></td>
      <td><?php if ($r['estado'] === 'Finalizada'): ?><a href="/solicitudes/<?= (int) $r['id_solicitud'] ?>/constancia.pdf">Constancia PDF</a><?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
</div>
