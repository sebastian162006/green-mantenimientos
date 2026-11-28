<?php
$rol = $usuario['rol'];
$mapa = ['Registrada' => 'st-reg', 'Asignada' => 'st-asig', 'En ejecución' => 'st-ejec', 'Finalizada' => 'st-fin', 'Cancelada' => 'st-canc'];
$visibles = array_filter($conteo, fn ($n, $estado) => !($rol === 'tecnico' && $estado === 'Registrada'), ARRAY_FILTER_USE_BOTH);
$total = array_sum($visibles);
?>
<div class="banner">
  <div>
    <span class="eyebrow"><?= e(match ($rol) { 'administrador' => 'Panel de administración', 'tecnico' => 'Panel del técnico', default => 'Mi cuenta' }) ?></span>
    <h1><?= e(saludo()) ?>, <?= e($usuario['nombres'] ?: 'bienvenido') ?></h1>
    <p class="muted"><span class="fecha-hoy"><?= e(mb_strtoupper(mb_substr(fecha_larga_es(), 0, 1)) . mb_substr(fecha_larga_es(), 1)) ?></span> · <?= match ($rol) {
      'administrador' => 'Resumen de las solicitudes de la empresa.',
      'tecnico' => 'Estos son los servicios que tiene asignados.',
      default => 'Estas son sus solicitudes de servicio.' } ?></p>
  </div>
  <div class="acc">
    <?php if ($rol !== 'tecnico'): ?><a class="btn" href="/solicitudes/nueva">+ Nueva solicitud</a><?php endif; ?>
    <?php if ($rol === 'administrador'): ?><a class="btn sec" href="/clientes/nuevo">Nuevo cliente</a><?php endif; ?>
  </div>
</div>

<?php if ($rol === 'administrador' && ($conteo['Registrada'] ?? 0) > 0): ?>
  <a class="aviso-accion" href="/solicitudes?estado=<?= (int) \App\Models\Catalogo::idEstado('Registrada') ?>">
    <span class="punto" aria-hidden="true"></span>
    <span><b><?= (int) $conteo['Registrada'] ?> <?= $conteo['Registrada'] === 1 ? 'solicitud espera' : 'solicitudes esperan' ?> técnico.</b> Asígnelas para que queden programadas.</span>
    <span class="ir">Ver ›</span>
  </a>
<?php endif; ?>

<div class="stats">
  <?php foreach ($visibles as $estado => $n): ?>
    <a class="stat <?= $mapa[$estado] ?>" href="/solicitudes?estado=<?= (int) \App\Models\Catalogo::idEstado($estado) ?>"><b><?= $n ?></b><span><?= e($estado) ?></span></a>
  <?php endforeach; ?>
  <?php if ($totalClientes !== null): ?><a class="stat st-cli" href="/clientes"><b><?= (int) $totalClientes ?></b><span>Clientes</span></a><?php endif; ?>
</div>

<div class="grid g-main">
  <div class="card">
    <h2><?= $rol === 'cliente' ? 'Próximos servicios' : 'Agenda de servicios' ?></h2>
    <?php if (!$proximos): ?>
      <div class="vacio">No hay servicios programados por ahora.</div>
    <?php else: ?>
    <ul class="agenda">
      <?php foreach ($proximos as $r):
        [$rel, $relClase] = relativo_dias($r['fecha_programada']);
        $t = strtotime($r['fecha_programada']);
        $meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic']; ?>
      <li>
        <a href="/solicitudes/<?= (int) $r['id_solicitud'] ?>">
          <span class="dia"><b><?= (int) date('j', $t) ?></b><small><?= $meses[(int) date('n', $t) - 1] ?></small></span>
          <span class="info">
            <b><?= e(implode(', ', $r['servicios']) ?: 'Servicio') ?></b>
            <small><?= e(trim($r['cli_nombres'] . ' ' . $r['cli_apellidos'])) ?> · <?= e($r['sede']) ?> · <?= e($r['municipio']) ?></small>
            <?php if ($rol === 'administrador'): ?><small>Técnico: <?= $r['tec_nombres'] ? e(trim($r['tec_nombres'] . ' ' . $r['tec_apellidos'])) : 'sin asignar' ?></small><?php endif; ?>
          </span>
          <span class="fin">
            <span class="rel <?= e($relClase) ?>"><?= e($rel) ?></span>
            <span class="badge <?= estado_clase($r['estado']) ?>"><?= e($r['estado']) ?></span>
          </span>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2>Solicitudes por estado</h2>
    <?php if ($total === 0): ?>
      <div class="vacio">Aún no hay solicitudes para mostrar.</div>
    <?php else:
      $acum = 0.0; $lon = 100.0; ?>
    <div class="donut-wrap">
      <svg class="donut" viewBox="0 0 42 42" role="img" aria-label="Distribución de <?= $total ?> solicitudes por estado">
        <circle class="dn-fondo" cx="21" cy="21" r="15.9155" fill="none" stroke-width="5"/>
        <?php foreach ($visibles as $estado => $n): if ($n === 0) continue;
          $pct = $n / $total * 100;
          $traz = $pct >= 99.99 ? $pct : max(0.0, $pct - 0.9); ?>
        <circle class="dn <?= $mapa[$estado] ?>" cx="21" cy="21" r="15.9155" fill="none" stroke-width="5"
                stroke-dasharray="<?= number_format($traz, 2, '.', '') ?> <?= number_format($lon - $traz, 2, '.', '') ?>"
                stroke-dashoffset="<?= number_format(25 - $acum, 2, '.', '') ?>"><title><?= e($estado) ?>: <?= $n ?></title></circle>
        <?php $acum += $pct; endforeach; ?>
        <text class="dn-n" x="21" y="21.6" text-anchor="middle"><?= $total ?></text>
        <text class="dn-t" x="21" y="26.6" text-anchor="middle">solicitudes</text>
      </svg>
      <ul class="leyenda">
        <?php foreach ($visibles as $estado => $n): ?>
        <li><a href="/solicitudes?estado=<?= (int) \App\Models\Catalogo::idEstado($estado) ?>"><span class="pt <?= $mapa[$estado] ?>"></span><span class="nom"><?= e($estado) ?></span><b><?= $n ?></b><small><?= (int) round($n / $total * 100) ?>%</small></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <h2><?= $rol === 'tecnico' ? 'Servicios recientes' : 'Últimas solicitudes' ?></h2>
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
  <p class="right small" style="margin:.7rem 0 0"><a href="/solicitudes">Ver todas ›</a></p>
  <?php endif; ?>
</div>
