<?php
$f = fn($k) => e($filtros[$k] ?? '');
?>
<div class="head">
  <div><p class="crumb">Inicio › Calendario y visitas › Agenda del técnico</p><h1><?= $esTecnico ? 'Mi agenda' : 'Agenda del técnico' ?></h1></div>
  <a class="btn" href="index.php?r=visitas">Ver calendario</a>
</div>
<form class="card search" method="get" action="index.php" id="form-agenda">
  <input type="hidden" name="r" value="visitas/agenda">
  <?php if (!$esTecnico): ?>
  <select name="tecnico" aria-label="Técnico"><option value="">Seleccione el técnico…</option>
    <?php foreach ($tecnicos as $t): ?><option value="<?= $t['id_usuario'] ?>" <?= (int)$idTecnico === (int)$t['id_usuario'] ? 'selected' : '' ?>><?= e($t['nombre']) ?></option><?php endforeach; ?></select>
  <?php endif; ?>
  <label class="inline">Desde <input type="date" name="desde" value="<?= $f('desde') ?>"></label>
  <label class="inline">Hasta <input type="date" name="hasta" value="<?= $f('hasta') ?>"></label>
  <button class="btn" type="submit">Consultar</button>
</form>
<?php if ($error): ?>
  <div class="flash error"><?= e($error) ?></div>
<?php elseif (!$idTecnico): ?>
  <div class="empty">Seleccione un técnico para ver su agenda.</div>
<?php elseif (!$agenda): ?>
  <div class="empty" id="agenda-vacia">No se encontraron visitas para el periodo o filtros indicados.</div>
<?php else: ?>
  <p class="muted"><?= count($agenda) ?> visita(s) activa(s), en orden cronológico.</p>
  <table class="grid" id="tabla-agenda">
    <thead><tr><th>Fecha</th><th>Franja</th><th>Código</th><th>Cliente</th><th>Dirección</th><th>Equipo / servicio</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($agenda as $v): ?>
      <tr><td><?= fecha($v['fecha_visita']) ?></td><td><?= hora($v['hora_inicio']) ?>–<?= hora($v['hora_fin']) ?></td><td><?= e($v['codigo']) ?></td>
        <td><?= e($v['cliente']) ?></td><td><?= e($v['direccion']) ?></td><td><?= e(trim(($v['codigo_equipo'] ?? '') . ' ' . ($v['codigo_servicio'] ?? '')) ?: '—') ?></td>
        <td><span class="tag <?= claseEstado($v['estado']) ?>"><?= e($v['estado']) ?></span></td>
        <td><a href="index.php?r=visitas/ver&id=<?= (int)$v['id_visita'] ?>">Ver</a></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
