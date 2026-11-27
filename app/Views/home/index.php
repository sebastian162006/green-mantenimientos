<div class="top">
  <div>
    <h1>Hola, <?= e($usuario['nombres'] ?: 'bienvenido') ?></h1>
    <p class="muted"><?= match ($usuario['rol']) {
      'administrador' => 'Resumen de las solicitudes de la empresa.',
      'tecnico' => 'Estos son los servicios que tiene asignados.',
      default => 'Estas son sus solicitudes de servicio.' } ?></p>
  </div>
  <div class="acc">
    <?php if ($usuario['rol'] !== 'tecnico'): ?><a class="btn" href="/solicitudes/nueva">+ Nueva solicitud</a><?php endif; ?>
    <?php if ($usuario['rol'] === 'administrador'): ?><a class="btn sec" href="/clientes/nuevo">Nuevo cliente</a><?php endif; ?>
  </div>
</div>
<div class="stats">
  <?php $mapa = ['Registrada' => 'st-reg', 'Asignada' => 'st-asig', 'En ejecución' => 'st-ejec', 'Finalizada' => 'st-fin', 'Cancelada' => 'st-canc'];
  foreach ($conteo as $estado => $n): if ($usuario['rol'] === 'tecnico' && $estado === 'Registrada') continue; ?>
    <a class="stat <?= $mapa[$estado] ?>" href="/solicitudes?estado=<?= (int) \App\Models\Catalogo::idEstado($estado) ?>"><b><?= $n ?></b><span><?= e($estado) ?></span></a>
  <?php endforeach; ?>
  <?php if ($totalClientes !== null): ?><a class="stat" href="/clientes" style="border-left-color:#7a5cc7"><b><?= (int) $totalClientes ?></b><span>Clientes</span></a><?php endif; ?>
</div>
<div class="card">
  <h2><?= $usuario['rol'] === 'tecnico' ? 'Servicios recientes' : 'Últimas solicitudes' ?></h2>
  <?php if (!$recientes): ?>
    <div class="vacio">Aún no hay solicitudes.</div>
  <?php else: ?>
  <div class="tabla-wrap"><table>
    <thead><tr><th>Número</th><th>Cliente y sede</th><th>Servicio</th><th>Fecha</th><th>Estado</th></tr></thead>
    <tbody>
    <?php foreach ($recientes as $r): ?>
      <tr>
        <td class="num"><a href="/solicitudes/<?= (int) $r['id_solicitud'] ?>"><b><?= e($r['numero']) ?></b></a></td>
        <td><?= e(trim($r['cli_nombres'] . ' ' . $r['cli_apellidos'])) ?><br><span class="muted small"><?= e($r['sede']) ?> · <?= e($r['municipio']) ?></span></td>
        <td><?= e(implode(', ', $r['servicios'])) ?></td>
        <td class="num"><?= e(fecha_es($r['fecha_programada'] ?: $r['fecha_preferida'])) ?></td>
        <td><span class="badge <?= estado_clase($r['estado']) ?>"><?= e($r['estado']) ?></span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</div>
