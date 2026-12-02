<?php $id = (int)$equipo['id_equipo']; ?>
<div class="head"><div><p class="crumb">Inicio › Equipos › Historial técnico</p><h1><?= e($equipo['codigo'] . ' · ' . $equipo['tipo']) ?></h1></div>
  <button class="btn" onclick="window.print()">Imprimir</button></div>
<div class="tabs">
  <a href="index.php?r=equipos/ver&id=<?= $id ?>">Datos</a>
  <a class="on" href="index.php?r=equipos/historial&id=<?= $id ?>">Historial técnico</a>
  <a href="index.php?r=mantenimientos/historial&equipo=<?= $id ?>" id="tab-mnt">Mantenimientos</a>
</div>
<div class="kpis">
  <div class="kpi"><span>Total de servicios</span><strong><?= $total ?></strong></div>
  <div class="kpi"><span>Correctivos</span><strong><?= $correctivos ?></strong></div>
  <div class="kpi"><span>Último servicio</span><strong><?= fecha($ultimo) ?></strong></div>
</div>
<form class="card search" method="get" action="index.php">
  <input type="hidden" name="r" value="equipos/historial"><input type="hidden" name="id" value="<?= $id ?>">
  <label class="inline">Tipo
    <select name="tipo"><option value="">Todos</option>
      <?php foreach (\App\Logica\Servicio::TIPOS as $t): ?><option <?= $tipo === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?>
    </select></label>
  <label class="inline">Desde <input type="date" name="desde" value="<?= e($desde) ?>"></label>
  <label class="inline">Hasta <input type="date" name="hasta" value="<?= e($hasta) ?>"></label>
  <button class="btn" type="submit">Filtrar</button>
</form>
<?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif; ?>
<?php if (!$total): ?>
  <div class="empty">El equipo no tiene servicios registrados.</div>
<?php elseif (!$historial): ?>
  <div class="empty">No hay servicios que cumplan los filtros.</div>
<?php else: ?>
<table class="grid">
  <thead><tr><th>Fecha</th><th>Código</th><th>Tipo</th><th>Cliente</th><th>Descripción</th><th>Técnico</th><th>Estado</th></tr></thead>
  <tbody>
  <?php foreach ($historial as $s): ?>
    <tr><td><?= fecha($s['fecha_servicio']) ?></td><td><a href="index.php?r=servicios/ver&id=<?= $s['id_servicio'] ?>"><?= e($s['codigo']) ?></a></td>
      <td><?= e($s['tipo']) ?></td><td><?= e($s['razon_social']) ?></td><td><?= e($s['descripcion']) ?></td><td><?= e($s['tecnico'] ?? '—') ?></td>
      <td><span class="tag <?= etiqueta($s['estado']) ?>"><?= e($s['estado']) ?></span></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
<h2>Historial de asociaciones a clientes</h2>
<?php if (!$asociaciones): ?><div class="empty">El equipo no ha tenido asociaciones.</div><?php else: ?>
<table class="grid small">
  <thead><tr><th>Cliente</th><th>Desde</th><th>Hasta</th><th>Motivo</th><th>Registrado por</th></tr></thead>
  <tbody>
  <?php foreach ($asociaciones as $a): ?>
    <tr><td><?= e($a['razon_social']) ?></td><td><?= fecha($a['fecha_inicio']) ?></td><td><?= $a['fecha_fin'] ? fecha($a['fecha_fin']) : 'Vigente' ?></td>
      <td><?= e($a['motivo']) ?></td><td><?= e($a['usuario']) ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
