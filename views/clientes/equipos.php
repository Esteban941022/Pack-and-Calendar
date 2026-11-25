<?php $id = (int)$cliente['id_cliente']; ?>
<div class="head"><div><p class="crumb">Inicio › Clientes › Equipos asociados</p><h1><?= e($cliente['razon_social']) ?></h1></div></div>
<div class="tabs">
  <a href="index.php?r=clientes/ver&id=<?= $id ?>">Datos</a>
  <a class="on" href="index.php?r=clientes/equipos&id=<?= $id ?>">Equipos (<?= $total ?>)</a>
  <a href="index.php?r=clientes/historial&id=<?= $id ?>">Historial</a>
</div>
<form class="card search" method="get" action="index.php">
  <input type="hidden" name="r" value="clientes/equipos"><input type="hidden" name="id" value="<?= $id ?>">
  <label class="inline">Estado
    <select name="estado"><option value="">Todos</option>
      <?php foreach (\App\Logica\Equipo::ESTADOS as $s): ?><option <?= $estado === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
    </select></label>
  <button class="btn" type="submit">Filtrar</button>
  <span class="muted">Total de equipos del cliente: <strong><?= $total ?></strong></span>
</form>
<?php if (!$total): ?>
  <div class="empty">El cliente no tiene equipos asociados.</div>
<?php elseif (!$equipos): ?>
  <div class="empty">No hay equipos en estado «<?= e($estado) ?>».</div>
<?php else: ?>
<table class="grid">
  <thead><tr><th>Código</th><th>Tipo</th><th>Marca</th><th>Modelo</th><th>Serie</th><th>Ubicación</th><th>Estado</th></tr></thead>
  <tbody>
  <?php foreach ($equipos as $q): ?>
    <tr><td><a href="index.php?r=equipos/ver&id=<?= $q['id_equipo'] ?>"><?= e($q['codigo']) ?></a></td><td><?= e($q['tipo']) ?></td><td><?= e($q['marca']) ?></td><td><?= e($q['modelo']) ?></td>
      <td><?= e($q['num_serie']) ?></td><td><?= e($q['ubicacion']) ?></td>
      <td><span class="tag <?= etiqueta($q['estado']) ?>"><?= e($q['estado']) ?></span></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
