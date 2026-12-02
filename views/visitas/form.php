<?php
$err = fn($c) => isset($errores[$c]) ? '<span class="err">' . e($errores[$c]) . '</span>' : '';
$cls = fn($c) => isset($errores[$c]) ? ' class="invalid"' : '';
$val = fn($c) => e((string)($datos[$c] ?? ''));
$id = (int)($datos['id_visita'] ?? 0);
$accion = $edicion ? "index.php?r=visitas/editar&id=$id" : 'index.php?r=visitas/nueva';
?>
<div class="head"><div><p class="crumb">Inicio › Calendario y visitas › <?= $edicion ? 'Modificar' : 'Programar visita' ?></p>
  <h1><?= $edicion ? 'Modificar visita ' . e($datos['codigo']) : 'Programar visita técnica' ?></h1></div></div>
<?php if ($errores): ?><div class="flash error">Revise los campos marcados (<?= count($errores) ?>).<?= isset($errores['general']) ? ' ' . e($errores['general']) : '' ?></div><?php endif; ?>
<form class="card form" method="post" action="<?= $accion ?>" novalidate id="form-visita">
  <div class="cols">
    <?php if ($edicion): ?>
      <label>Código<input value="<?= $val('codigo') ?>" readonly></label>
      <label>Cliente<input value="<?= e($datos['cliente']) ?>" readonly></label>
      <label>Fecha<input value="<?= fecha($datos['fecha_visita']) ?>" readonly></label>
      <label>Franja horaria<input value="<?= hora($datos['hora_inicio']) ?> – <?= hora($datos['hora_fin']) ?>" readonly>
        <span class="note">La fecha y la franja se cambian con «Reprogramar».</span></label>
    <?php else: ?>
      <label class="wide">Cliente activo *
        <select name="id_cliente" id="sel-cliente"<?= $cls('id_cliente') ?> onchange="location='index.php?r=visitas/nueva&cliente='+this.value">
          <option value="">Seleccione…</option>
          <?php foreach ($clientes as $c): ?><option value="<?= $c['id_cliente'] ?>" <?= (string)$datos['id_cliente'] === (string)$c['id_cliente'] ? 'selected' : '' ?>><?= e($c['razon_social']) ?></option><?php endforeach; ?>
        </select><?= $err('id_cliente') ?></label>
    <?php endif; ?>
    <label>Servicio vinculado (opcional)
      <select name="id_servicio"<?= $cls('id_servicio') ?>><option value="">Sin servicio</option>
        <?php foreach ($servicios as $s): ?><option value="<?= $s['id_servicio'] ?>" <?= (string)($datos['id_servicio'] ?? '') === (string)$s['id_servicio'] ? 'selected' : '' ?>><?= e($s['codigo'] . ' · ' . $s['tipo'] . ' (' . $s['estado'] . ')') ?></option><?php endforeach; ?>
      </select><?= $err('id_servicio') ?></label>
    <label>Equipo (opcional)
      <select name="id_equipo"<?= $cls('id_equipo') ?>><option value="">Sin equipo</option>
        <?php foreach ($equipos as $q): ?><option value="<?= $q['id_equipo'] ?>" <?= (string)($datos['id_equipo'] ?? '') === (string)$q['id_equipo'] ? 'selected' : '' ?>><?= e($q['codigo'] . ' · ' . $q['tipo']) ?></option><?php endforeach; ?>
      </select><?= $err('id_equipo') ?></label>
    <?php if (!$edicion): ?>
      <label>Fecha *<input type="date" name="fecha_visita" min="<?= date('Y-m-d') ?>" value="<?= $val('fecha_visita') ?>"<?= $cls('fecha_visita') ?>><?= $err('fecha_visita') ?></label>
      <div class="dos">
        <label>Hora de inicio *<input type="time" name="hora_inicio" value="<?= e(hora($datos['hora_inicio'] ?? '') === '—' ? '' : hora($datos['hora_inicio'])) ?>"<?= $cls('hora_inicio') ?>><?= $err('hora_inicio') ?></label>
        <label>Hora de fin *<input type="time" name="hora_fin" value="<?= e(hora($datos['hora_fin'] ?? '') === '—' ? '' : hora($datos['hora_fin'])) ?>"<?= $cls('hora_fin') ?>><?= $err('hora_fin') ?></label>
      </div>
    <?php endif; ?>
    <label>Técnico responsable *
      <select name="id_tecnico"<?= $cls('id_tecnico') ?>><option value="">Seleccione…</option>
        <?php foreach ($tecnicos as $t): ?><option value="<?= $t['id_usuario'] ?>" <?= (string)($datos['id_tecnico'] ?? '') === (string)$t['id_usuario'] ? 'selected' : '' ?>><?= e($t['nombre']) ?></option><?php endforeach; ?>
      </select><?= $err('id_tecnico') ?></label>
    <label>Contacto en planta<input name="contacto_planta" maxlength="80" value="<?= $val('contacto_planta') ?>"<?= $cls('contacto_planta') ?>><?= $err('contacto_planta') ?></label>
    <label class="wide">Dirección de planta *<input name="direccion" maxlength="150" value="<?= $val('direccion') ?>"<?= $cls('direccion') ?>><?= $err('direccion') ?></label>
    <label class="wide">Notas / indicaciones de ingreso<textarea name="notas" maxlength="300"<?= $cls('notas') ?>><?= $val('notas') ?></textarea><?= $err('notas') ?></label>
  </div>
  <div class="actions">
    <a class="btn" href="<?= $edicion ? "index.php?r=visitas/ver&id=$id" : 'index.php?r=visitas' ?>">Cancelar</a>
    <button class="btn primary" type="submit"><?= $edicion ? 'Guardar cambios' : 'Guardar visita' ?></button>
  </div>
</form>
