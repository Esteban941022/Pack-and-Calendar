<?php $id = (int)$visita['id_visita']; ?>
<div class="head">
  <div><p class="crumb">Inicio › Calendario y visitas › Historial de reprogramaciones</p>
    <h1>Reprogramaciones de <?= e($visita['codigo']) ?> <span class="tag <?= claseEstado($visita['estado']) ?>"><?= e($visita['estado']) ?></span></h1></div>
  <a class="btn" href="index.php?r=visitas/ver&id=<?= $id ?>">Volver a la ficha</a>
</div>
<p class="muted"><?= e($visita['cliente']) ?> · programación actual <?= fecha($visita['fecha_visita']) ?> <?= hora($visita['hora_inicio']) ?>–<?= hora($visita['hora_fin']) ?> · <?= e($visita['tecnico']) ?></p>
<?php if (!$reprogramaciones): ?>
  <div class="empty">La visita no ha sido reprogramada.</div>
<?php else: ?>
<table class="grid" id="tabla-historial-reprog">
  <thead><tr><th>Fecha del cambio</th><th>Programación anterior</th><th>Nueva programación</th><th>Motivo</th><th>Usuario</th></tr></thead>
  <tbody>
  <?php foreach ($reprogramaciones as $r): ?>
    <tr><td><?= fecha($r['fecha_cambio']) ?></td>
      <td><?= fecha($r['fecha_anterior']) ?> <?= hora($r['hora_inicio_anterior']) ?>–<?= hora($r['hora_fin_anterior']) ?></td>
      <td><?= fecha($r['fecha_nueva']) ?> <?= hora($r['hora_inicio_nueva']) ?>–<?= hora($r['hora_fin_nueva']) ?></td>
      <td><?= e($r['motivo']) ?></td><td><?= e($r['usuario']) ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
