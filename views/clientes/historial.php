<?php $id = (int)$cliente['id_cliente']; ?>
<div class="head"><div><p class="crumb">Inicio › Clientes › Historial</p><h1><?= e($cliente['razon_social']) ?></h1></div>
  <button class="btn" onclick="window.print()">Imprimir</button></div>
<div class="tabs">
  <a href="index.php?r=clientes/ver&id=<?= $id ?>">Datos</a>
  <a href="index.php?r=clientes/equipos&id=<?= $id ?>">Equipos</a>
  <a class="on" href="index.php?r=clientes/historial&id=<?= $id ?>">Historial</a>
</div>
<div class="kpis">
  <div class="kpi"><span>Total de servicios</span><strong><?= $resumen['total'] ?></strong></div>
  <div class="kpi"><span>Último servicio</span><strong><?= fecha($resumen['ultimo']) ?></strong></div>
</div>
<form class="card search" method="get" action="index.php">
  <input type="hidden" name="r" value="clientes/historial"><input type="hidden" name="id" value="<?= $id ?>">
  <label class="inline">Tipo
    <select name="tipo"><option value="">Todos</option>
      <?php foreach (\App\Models\Servicio::TIPOS as $t): ?><option <?= $tipo === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?>
    </select></label>
  <label class="inline">Desde <input type="date" name="desde" value="<?= e($desde) ?>"></label>
  <label class="inline">Hasta <input type="date" name="hasta" value="<?= e($hasta) ?>"></label>
  <button class="btn" type="submit">Filtrar</button>
</form>
<?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif; ?>
<?php if (!$resumen['total']): ?>
  <div class="empty">El cliente no tiene servicios registrados.</div>
<?php elseif (!$historial): ?>
  <div class="empty">No hay servicios que cumplan los filtros.</div>
<?php else: ?>
<table class="grid">
  <thead><tr><th>Fecha</th><th>Tipo de servicio</th><th>Equipo</th><th>Descripción</th><th>Responsable</th><th>Estado</th></tr></thead>
  <tbody>
  <?php foreach ($historial as $s): ?>
    <tr><td><?= fecha($s['fecha_servicio']) ?></td><td><?= e($s['tipo']) ?></td>
      <td><?= e($s['equipo_codigo'] ? $s['equipo_codigo'] . ' · ' . $s['equipo_tipo'] : '—') ?></td>
      <td><?= e($s['descripcion']) ?></td><td><?= e($s['resp_nombres'] . ' ' . $s['resp_apellidos']) ?></td>
      <td><span class="tag <?= etiqueta($s['estado']) ?>"><?= e($s['estado']) ?></span></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
