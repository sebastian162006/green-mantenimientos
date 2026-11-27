<div class="top"><div><h1>Empleados</h1><p class="muted">Personal de la empresa y acceso al sistema.</p></div><div class="acc"><a class="btn" href="/empleados/nuevo">+ Nuevo empleado</a></div></div>
<div class="card">
  <form method="get" action="/empleados" class="filtros" style="grid-template-columns:3fr 1fr auto">
    <div class="field"><label for="q">Buscar</label><input type="text" id="q" name="q" value="<?= e($q) ?>" placeholder="Nombre, documento o correo"></div>
    <div class="field"><label for="tipo">Cargo</label><select id="tipo" name="tipo"><option value="">Todos</option><?php foreach ($tipos as $t): ?><option value="<?= (int) $t['id_tipo_empleado'] ?>"<?= selected($tipo, $t['id_tipo_empleado']) ?>><?= e($t['nombre']) ?></option><?php endforeach; ?></select></div>
    <button class="btn sec" type="submit">Filtrar</button>
  </form>
  <?php if (!$empleados): ?><div class="vacio">No hay empleados con ese criterio.</div><?php else: ?>
  <div class="tabla-wrap"><table>
    <thead><tr><th>Empleado</th><th>Cargo</th><th>Contacto</th><th>Acceso</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($empleados as $e_): ?>
      <tr>
        <td><b><?= e(nombre_completo($e_)) ?></b><br><span class="muted small"><?= e($e_['documento']) ?></span></td>
        <td><?= e($e_['tipo']) ?></td>
        <td><?= e($e_['telefono']) ?><br><span class="muted small"><?= e($e_['correo']) ?></span></td>
        <td><?= $e_['tiene_acceso'] ? 'Con acceso' : '—' ?></td>
        <td><span class="badge <?= $e_['activo'] ? 'st-fin' : 'st-canc' ?>"><?= $e_['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
        <td class="right" style="white-space:nowrap"><a class="btn sec sm" href="/empleados/<?= (int) $e_['id_empleado'] ?>/editar">Editar</a>
          <form method="post" action="/empleados/<?= (int) $e_['id_empleado'] ?>/estado" style="display:inline" data-confirmar="<?= $e_['activo'] ? '¿Inactivar al empleado? Su acceso quedará deshabilitado.' : '¿Reactivar al empleado?' ?>"><?= csrf_field() ?><button class="btn peligro sm" type="submit"><?= $e_['activo'] ? 'Inactivar' : 'Reactivar' ?></button></form></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</div>
