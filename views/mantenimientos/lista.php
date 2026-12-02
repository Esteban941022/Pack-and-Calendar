<?php
use App\Logica\Mantenimiento;

$f = fn($k) => e($filtros[$k] ?? '');
$sel = fn($k, $v) => (($filtros[$k] ?? '') === (string)$v) ? 'selected' : '';
$pag = fn(int $p) => 'index.php?' . http_build_query(array_merge(['r' => 'mantenimientos'], $filtros, ['p' => $p]));
?>
<div class="head">
  <div><p class="crumb">Inicio › Mantenimientos</p><h1>Mantenimientos</h1></div>
  <div class="acciones-head">
    <a class="btn" href="index.php?r=mantenimientos/historial">Historial por equipo</a>
    <a class="btn primary" id="btn-nuevo-mnt" href="index.php?r=mantenimientos/nuevo">+ Nuevo mantenimiento</a>
  </div>
</div>
<form class="card search" method="get" action="index.php" id="form-filtros-mnt">
  <input type="hidden" name="r" value="mantenimientos">
  <input type="text" name="q" value="<?= $f('q') ?>" placeholder="Código MNT, equipo, serie, cliente o trabajo" aria-label="Búsqueda">
  <select name="id_cliente" aria-label="Cliente"><option value="">Cliente</option>
    <?php foreach ($clientes as $c): ?><option value="<?= $c['id_cliente'] ?>" <?= $sel('id_cliente', $c['id_cliente']) ?>><?= e($c['razon_social']) ?></option><?php endforeach; ?></select>
  <select name="id_tecnico" aria-label="Técnico"><option value="">Técnico</option>
    <?php foreach ($tecnicos as $t): ?><option value="<?= $t['id_usuario'] ?>" <?= $sel('id_tecnico', $t['id_usuario']) ?>><?= e($t['nombre']) ?></option><?php endforeach; ?></select>
  <select name="tipo" aria-label="Tipo"><option value="">Tipo</option>
    <?php foreach (Mantenimiento::TIPOS as $t): ?><option <?= $sel('tipo', $t) ?>><?= $t ?></option><?php endforeach; ?></select>
  <select name="estado" aria-label="Estado"><option value="">Estado</option>
    <?php foreach (Mantenimiento::ESTADOS as $t): ?><option <?= $sel('estado', $t) ?>><?= $t ?></option><?php endforeach; ?></select>
  <label class="inline">Desde <input type="date" name="desde" value="<?= $f('desde') ?>"></label>
  <label class="inline">Hasta <input type="date" name="hasta" value="<?= $f('hasta') ?>"></label>
  <button class="btn" type="submit">Filtrar</button>
</form>
<?php if ($error): ?>
  <div class="flash error"><?= e($error) ?></div>
<?php elseif (!$res['filas']): ?>
  <div class="empty" id="sin-mnt">No se encontraron mantenimientos con los filtros indicados.</div>
<?php else: ?>
  <p class="muted"><?= $res['total'] ?> mantenimiento(s) · página <?= $res['pagina'] ?> de <?= $res['paginas'] ?></p>
  <table class="grid" id="tabla-mnt">
    <thead><tr><th>Código</th><th>Fecha</th><th>Tipo</th><th>Equipo</th><th>Cliente</th><th>Técnico</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($res['filas'] as $m): ?>
      <tr class="<?= $m['estado'] === 'Anulado' ? 'anulado' : '' ?>"><td><?= e($m['codigo']) ?></td><td><?= fecha($m['fecha_ejecucion']) ?></td>
        <td><span class="tag tipo-<?= e($m['tipo']) ?>"><?= e($m['tipo']) ?></span></td>
        <td><?= e($m['codigo_equipo'] . ' · ' . $m['tipo_equipo']) ?></td><td><?= e($m['cliente'] ?? 'Sin asociar') ?></td><td><?= e($m['tecnico']) ?></td>
        <td><span class="tag <?= etiqueta($m['estado']) ?>"><?= e($m['estado']) ?></span></td>
        <td><a href="index.php?r=mantenimientos/ver&id=<?= (int)$m['id_mantenimiento'] ?>">Ver ficha</a></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php if ($res['paginas'] > 1): ?>
  <div class="pager"><?php for ($i = 1; $i <= $res['paginas']; $i++): ?><a class="<?= $i === $res['pagina'] ? 'on' : '' ?>" href="<?= e($pag($i)) ?>"><?= $i ?></a><?php endfor; ?></div>
  <?php endif; ?>
<?php endif; ?>
