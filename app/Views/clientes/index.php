<div class="top">
  <div><h1>Clientes</h1><p class="muted"><?= (int) $total ?> cliente(s) encontrados</p></div>
  <div class="acc"><a class="btn" href="/clientes/nuevo">+ Nuevo cliente</a></div>
</div>
<div class="card">
  <form method="get" action="/clientes" class="filtros" style="grid-template-columns:3fr 1fr auto">
    <div class="field"><label for="q">Buscar</label><input type="text" id="q" name="q" value="<?= e($q) ?>" placeholder="Nombre, documento, teléfono o correo"></div>
    <div class="field"><label for="estado">Estado</label><select id="estado" name="estado"><option value="activos"<?= selected($estadoFiltro, 'activos') ?>>Activos</option><option value="inactivos"<?= selected($estadoFiltro, 'inactivos') ?>>Inactivos</option><option value="todos"<?= selected($estadoFiltro, 'todos') ?>>Todos</option></select></div>
    <button class="btn sec" type="submit">Filtrar</button>
  </form>
  <?php if (!$filas): ?><div class="vacio">No hay clientes con ese criterio.</div><?php else: ?>
  <div class="tabla-wrap"><table>
    <thead><tr><th>Cliente</th><th>Documento</th><th>Contacto</th><th>Tipo</th><th>Solicitudes</th><th>Estado</th></tr></thead>
    <tbody>
    <?php foreach ($filas as $c): ?>
      <tr>
        <td><a href="/clientes/<?= (int) $c['id_cliente'] ?>"><b><?= e(nombre_completo($c)) ?></b></a></td>
        <td class="num"><?= e($c['tipo_documento'] . ' ' . $c['documento']) ?></td>
        <td><?= e($c['telefono']) ?><br><span class="muted small"><?= e($c['correo']) ?></span></td>
        <td><?= e(ucfirst($c['tipo_cliente'])) ?></td>
        <td class="num"><?= (int) $c['n_solicitudes'] ?></td>
        <td><span class="badge <?= $c['activo'] ? 'st-fin' : 'st-canc' ?>"><?= $c['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?= paginacion($pagina, $paginas, ['q' => $q, 'estado' => $estadoFiltro], '/clientes') ?>
  <?php endif; ?>
</div>
