<?php $id = (int) $s['id_solicitud']; $oc = old_raw('cant', []); $ou = old_raw('uni', []); $od = old_raw('detalle', []); ?>
<div class="top"><div><h1>Reporte del servicio <?= e($s['numero']) ?></h1>
  <p class="muted"><?= e(nombre_completo(['nombres' => $s['cli_nombres'], 'apellidos' => $s['cli_apellidos']])) ?> · <?= e($s['direccion']) ?>, <?= e($s['municipio']) ?></p></div>
  <div class="acc"><a class="btn sec" href="/solicitudes/<?= $id ?>">← Volver</a></div></div>
<div class="card">
<form method="post" action="/solicitudes/<?= $id ?>/reporte" novalidate>
  <?= csrf_field() ?>
  <h2>Ejecución</h2>
  <div class="row r3">
    <div class="field"><label for="fecha_ejecucion">Fecha de ejecución</label><input type="date" id="fecha_ejecucion" name="fecha_ejecucion" max="<?= date('Y-m-d') ?>" value="<?= old('fecha_ejecucion', date('Y-m-d')) ?>"><?= err('fecha_ejecucion') ?></div>
    <div class="field"><label for="hora_inicio">Hora de inicio</label><input type="time" id="hora_inicio" name="hora_inicio" value="<?= old('hora_inicio') ?>"><?= err('hora_inicio') ?></div>
    <div class="field"><label for="hora_fin">Hora de fin</label><input type="time" id="hora_fin" name="hora_fin" value="<?= old('hora_fin') ?>"><?= err('hora_fin') ?></div>
  </div>
  <fieldset><legend>Cantidad atendida por servicio</legend>
    <?php
    $hayPozoRep = false; $dispUniDef = 'm3';
    foreach ($s['items'] as $itx) {
        if (str_contains(mb_strtolower($itx['servicio']), 'pozo séptico')) { $hayPozoRep = true; }
        if ($itx['unidad_sugerida'] === 'm3' && ($itx['capacidad_unidad'] ?? 'm3') === 'L') { $dispUniDef = 'L'; }
    }
    $dispTipoDef = $hayPozoRep ? 'Lodos de pozo séptico' : 'Grasas y residuos de trampa de grasa';
    foreach ($s['items'] as $i => $it): ?>
    <div class="row r3 r-disp">
      <div class="field"><label>Servicio</label><div style="padding:.55rem 0;font-weight:600"><?= e($it['servicio']) ?></div></div>
      <div class="field"><label for="cant_<?= $i ?>">Cantidad</label><input type="text" inputmode="decimal" id="cant_<?= $i ?>" name="cant[<?= $i ?>]" value="<?= e($oc[$i] ?? '') ?>"><?= err("cant_$i") ?></div>
      <div class="field"><label for="uni_<?= $i ?>">Unidad</label><select id="uni_<?= $i ?>" name="uni[<?= $i ?>]"><?php $uniDef = ($it['unidad_sugerida'] === 'm3' && ($it['capacidad_unidad'] ?? 'm3') === 'L') ? 'L' : $it['unidad_sugerida']; foreach (['m3' => 'm³', 'L' => 'L', 'und' => 'und'] as $k => $t): ?><option value="<?= $k ?>"<?= selected($ou[$i] ?? $uniDef, $k) ?>><?= $t ?></option><?php endforeach; ?></select><?= err("uni_$i") ?></div>
      <div class="field"><label for="det_<?= $i ?>">Detalle</label><input type="text" id="det_<?= $i ?>" name="detalle[<?= $i ?>]" value="<?= e($od[$i] ?? '') ?>" maxlength="120"></div>
    </div>
    <?php endforeach; ?>
  </fieldset>
  <fieldset><legend>Disposición final de residuos</legend>
    <p class="muted small" style="margin-top:0">Obligatoria si se extrajeron residuos: registre el control de descarga de la planta.</p>
    <?php $os = old_raw('disp_sitio', ['']); $n = max(1, count((array) $os));
    for ($j = 0; $j < $n; $j++): ?>
    <div class="row r3">
      <div class="field"><label for="disp_sitio_<?= $j ?>">Planta o sitio</label><input type="text" id="disp_sitio_<?= $j ?>" name="disp_sitio[]" value="<?= e(old_raw('disp_sitio', [])[$j] ?? '') ?>"><?= err("disp_sitio_$j") ?></div>
      <div class="field"><label for="disp_control_<?= $j ?>">N.º control de descarga</label><input type="text" id="disp_control_<?= $j ?>" name="disp_control[]" value="<?= e(old_raw('disp_control', [])[$j] ?? '') ?>"><?= err("disp_control_$j") ?></div>
      <div class="field"><label for="disp_fecha_<?= $j ?>">Fecha y hora</label><input type="datetime-local" id="disp_fecha_<?= $j ?>" name="disp_fecha[]" value="<?= e(old_raw('disp_fecha', [])[$j] ?? '') ?>"><?= err("disp_fecha_$j") ?></div>
    </div>
    <div class="row r4">
      <div class="field"><label for="disp_tipo_<?= $j ?>">Tipo de residuo</label><input type="text" id="disp_tipo_<?= $j ?>" name="disp_tipo[]" value="<?= e(old_raw('disp_tipo', [])[$j] ?? $dispTipoDef) ?>"><?= err("disp_tipo_$j") ?></div>
      <div class="field"><label for="disp_cant_<?= $j ?>">Cantidad</label><input type="text" inputmode="decimal" id="disp_cant_<?= $j ?>" name="disp_cant[]" value="<?= e(old_raw('disp_cant', [])[$j] ?? '') ?>"><?= err("disp_cant_$j") ?></div>
      <div class="field"><label for="disp_uni_<?= $j ?>">Unidad</label><select id="disp_uni_<?= $j ?>" name="disp_uni[]"><?php foreach (['m3' => 'm³', 'L' => 'L', 'kg' => 'kg'] as $k => $t): ?><option value="<?= $k ?>"<?= selected(old_raw('disp_uni', [])[$j] ?? $dispUniDef, $k) ?>><?= $t ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="disp_tiquete_<?= $j ?>">Tiquete de báscula</label><input type="text" id="disp_tiquete_<?= $j ?>" name="disp_tiquete[]" value="<?= e(old_raw('disp_tiquete', [])[$j] ?? '') ?>"></div>
    </div>
    <?php endfor; ?>
  </fieldset>
  <fieldset><legend>Recibe y vehículo</legend>
    <div class="row r4">
      <div class="field"><label for="recibido_por">Recibido por</label><input type="text" id="recibido_por" name="recibido_por" value="<?= old('recibido_por', $s['contacto_nombre']) ?>"><?= err('recibido_por') ?></div>
      <div class="field"><label for="documento_recibe">Documento de quien recibe</label><input type="text" id="documento_recibe" name="documento_recibe" value="<?= old('documento_recibe') ?>"><?= err('documento_recibe') ?></div>
      <div class="field"><label for="conductor">Conductor</label><input type="text" id="conductor" name="conductor" value="<?= old('conductor') ?>"><?= err('conductor') ?></div>
      <div class="field"><label for="placa">Placa</label><input type="text" id="placa" name="placa" value="<?= old('placa') ?>" maxlength="10"><?= err('placa') ?></div>
    </div>
  </fieldset>
  <div class="field"><label for="observaciones">Observaciones</label><textarea id="observaciones" name="observaciones" rows="3" maxlength="500"><?= old('observaciones') ?></textarea><?= err('observaciones') ?></div>
  <button class="btn" type="submit">Finalizar servicio y generar constancia</button>
</form>
</div>
