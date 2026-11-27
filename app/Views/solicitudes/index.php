<?php $rol = $usuario['rol']; ?>
<div class="top">
  <div><h1><?= e($titulo) ?></h1><p class="muted"><?= (int) $total ?> resultado(s)</p></div>
  <?php if ($rol !== 'tecnico'): ?><div class="acc"><a class="btn" href="/solicitudes/nueva">+ Nueva solicitud</a></div><?php endif; ?>
</div>
<div class="card">
  <form method="get" action="/solicitudes" class="filtros"<?= $rol === 'administrador' ? '' : ' style="grid-template-columns:2fr 1fr 1fr 1fr auto"' ?>>
    <div class="field"><label for="q">Buscar</label><input type="text" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Número, cliente o dirección"></div>
    <div class="field"><label for="estado">Estado</label><select id="estado" name="estado"><option value="">Todos</option><?php foreach ($estados as $es): ?><option value="<?= (int) $es['id_estado'] ?>"<?= selected($f['estado'], $es['id_estado']) ?>><?= e($es['nombre']) ?></option><?php endforeach; ?></select></div>
    <?php if ($rol === 'administrador'): ?>
    <div class="field"><label for="tecnico">Técnico</label><select id="tecnico" name="tecnico"><option value="">Todos</option><?php foreach ($tecnicos as $t): ?><option value="<?= (int) $t['id_empleado'] ?>"<?= selected($f['tecnico'], $t['id_empleado']) ?>><?= e(nombre_completo($t)) ?></option><?php endforeach; ?></select></div>
    <?php endif; ?>
    <div class="field"><label for="desde">Desde</label><input type="date" id="desde" name="desde" value="<?= e($f['desde']) ?>"></div>
    <div class="field"><label for="hasta">Hasta</label><input type="date" id="hasta" name="hasta" value="<?= e($f['hasta']) ?>"></div>
    <button class="btn sec" type="submit">Filtrar</button>
  </form>
  <?php if (!$filas): ?><div class="vacio">No hay solicitudes con ese criterio.</div><?php else: ?>
  <div class="tabla-wrap"><table>
    <thead><tr><th>Número</th><?php if ($rol !== 'cliente'): ?><th>Cliente</th><?php endif; ?><th>Servicios</th><th>Sede</th><th>Fecha</th><?php if ($rol === 'administrador'): ?><th>Técnico</th><?php endif; ?><th>Estado</th></tr></thead>
    <tbody>
    <?php foreach ($filas as $r): ?>
      <tr>
        <td class="num"><a href="/solicitudes/<?= (int) $r['id_solicitud'] ?>"><b><?= e($r['numero']) ?></b></a></td>
        <?php if ($rol !== 'cliente'): ?><td><?= e(nombre_completo(['nombres' => $r['cli_nombres'], 'apellidos' => $r['cli_apellidos']])) ?></td><?php endif; ?>
        <td><?= e(implode(', ', $r['servicios'])) ?></td>
        <td><?= e($r['sede']) ?><br><span class="muted small"><?= e($r['municipio']) ?></span></td>
        <td class="num"><?= e(fecha_es($r['fecha_programada'] ?: $r['fecha_preferida'])) ?></td>
        <?php if ($rol === 'administrador'): ?><td><?= $r['tec_nombres'] ? e(trim($r['tec_nombres'] . ' ' . $r['tec_apellidos'])) : '<span class="muted">Sin asignar</span>' ?></td><?php endif; ?>
        <td><span class="badge <?= estado_clase($r['estado']) ?>"><?= e($r['estado']) ?></span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?= paginacion($pagina, $paginas, $f, '/solicitudes') ?>
  <?php endif; ?>
</div>
