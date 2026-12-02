<?php
$err = fn($c) => isset($errores[$c]) ? '<span class="err">' . e($errores[$c]) . '</span>' : '';
$cls = fn($c) => isset($errores[$c]) ? ' class="invalid"' : '';
$val = fn($c) => e((string)($datos[$c] ?? ''));
$id = (int)$visita['id_visita'];
?>
<div class="head"><div><p class="crumb">Inicio › Calendario y visitas › Reprogramar</p>
  <h1>Reprogramar visita <?= e($visita['codigo']) ?></h1></div></div>
<?php if ($errores): ?><div class="flash error"><?= isset($errores['general']) ? e($errores['general']) : 'Revise los campos marcados (' . count($errores) . ').' ?></div><?php endif; ?>
<div class="card">
  <dl class="data two">
    <dt>Cliente</dt><dd><?= e($visita['cliente']) ?></dd>
    <dt>Técnico actual</dt><dd><?= e($visita['tecnico']) ?></dd>
    <dt>Fecha actual</dt><dd id="fecha-actual"><?= fecha($visita['fecha_visita']) ?></dd>
    <dt>Franja actual</dt><dd><?= hora($visita['hora_inicio']) ?> – <?= hora($visita['hora_fin']) ?></dd>
  </dl>
</div>
<form class="card form" method="post" action="index.php?r=visitas/reprogramar&id=<?= $id ?>" novalidate id="form-reprogramar">
  <div class="cols">
    <label>Nueva fecha *<input type="date" name="fecha_visita" min="<?= date('Y-m-d') ?>" value="<?= $val('fecha_visita') ?>"<?= $cls('fecha_visita') ?>><?= $err('fecha_visita') ?></label>
    <label>Técnico (opcional, para cambiarlo)
      <select name="id_tecnico"<?= $cls('id_tecnico') ?>><option value="">Conservar <?= e($visita['tecnico']) ?></option>
        <?php foreach ($tecnicos as $t): ?><option value="<?= $t['id_usuario'] ?>" <?= (string)($datos['id_tecnico'] ?? '') === (string)$t['id_usuario'] ? 'selected' : '' ?>><?= e($t['nombre']) ?></option><?php endforeach; ?>
      </select><?= $err('id_tecnico') ?></label>
    <label>Nueva hora de inicio *<input type="time" name="hora_inicio" value="<?= $val('hora_inicio') ?>"<?= $cls('hora_inicio') ?>><?= $err('hora_inicio') ?></label>
    <label>Nueva hora de fin *<input type="time" name="hora_fin" value="<?= $val('hora_fin') ?>"<?= $cls('hora_fin') ?>><?= $err('hora_fin') ?></label>
    <label class="wide">Motivo de la reprogramación * (mínimo 10 caracteres)<textarea name="motivo"<?= $cls('motivo') ?>><?= $val('motivo') ?></textarea><?= $err('motivo') ?></label>
  </div>
  <div class="actions">
    <a class="btn" href="index.php?r=visitas/ver&id=<?= $id ?>">Volver</a>
    <button class="btn primary" type="submit">Confirmar reprogramación</button>
  </div>
</form>
