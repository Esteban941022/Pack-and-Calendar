<div class="head"><div><p class="crumb">Inicio › Agenda técnica</p><h1>Agenda de servicios asignados</h1></div></div>
<?php if (!\App\Logica\Usuario::esTecnico($usuario)): ?>
<form class="card search" method="get" action="index.php">
  <input type="hidden" name="r" value="servicios/agenda">
  <label class="inline">Técnico
    <select name="tecnico"><?php foreach ($tecnicos as $t): ?><option value="<?= $t['id_usuario'] ?>" <?= (int)$t['id_usuario'] === $idTecnico ? 'selected' : '' ?>><?= e($t['nombre']) ?></option><?php endforeach; ?></select></label>
  <button class="btn" type="submit">Ver agenda</button>
</form>
<?php endif; ?>
<?php if (!$agenda): ?>
  <div class="empty">No hay servicios programados o en proceso para este técnico.</div>
<?php else: ?>
<table class="grid">
  <thead><tr><th>Fecha</th><th>Código</th><th>Tipo</th><th>Prioridad</th><th>Cliente</th><th>Equipo</th><th>Estado</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($agenda as $s): ?>
    <tr><td><?= fecha($s['fecha_programada']) ?></td><td><?= e($s['codigo']) ?></td><td><?= e($s['tipo']) ?></td>
      <td><span class="tag prio-<?= e($s['prioridad']) ?>"><?= e($s['prioridad']) ?></span></td><td><?= e($s['razon_social']) ?></td>
      <td><?= e($s['equipo_codigo'] ?? '—') ?></td><td><span class="tag <?= etiqueta($s['estado']) ?>"><?= e($s['estado']) ?></span></td>
      <td><a href="index.php?r=servicios/ver&id=<?= $s['id_servicio'] ?>">Atender</a></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
