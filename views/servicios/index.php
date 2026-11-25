<?php $f = fn($k) => e($filtros[$k] ?? ''); $sel = fn($k, $v) => (($filtros[$k] ?? '') === (string)$v) ? 'selected' : ''; ?>
<div class="head">
  <div><p class="crumb">Inicio › Servicios</p><h1>Servicios técnicos</h1></div>
  <?php if (\App\Logica\Usuario::puedeEditar($usuario)): ?>
    <a class="btn primary" id="btn-nuevo-servicio" href="index.php?r=servicios/nuevo">+ Nueva solicitud</a>
  <?php endif; ?>
</div>
<form class="card search" method="get" action="index.php">
  <input type="hidden" name="r" value="servicios">
  <input type="text" name="q" value="<?= $f('q') ?>" placeholder="Código, cliente o descripción" aria-label="Criterio de búsqueda">
  <select name="estado" aria-label="Estado"><option value="">Estado</option>
    <?php foreach (\App\Logica\Servicio::ESTADOS as $s): ?><option <?= $sel('estado', $s) ?>><?= $s ?></option><?php endforeach; ?></select>
  <select name="tipo" aria-label="Tipo"><option value="">Tipo</option>
    <?php foreach (\App\Logica\Servicio::TIPOS as $s): ?><option <?= $sel('tipo', $s) ?>><?= $s ?></option><?php endforeach; ?></select>
  <select name="prioridad" aria-label="Prioridad"><option value="">Prioridad</option>
    <?php foreach (\App\Logica\Servicio::PRIORIDADES as $s): ?><option <?= $sel('prioridad', $s) ?>><?= $s ?></option><?php endforeach; ?></select>
  <select name="id_tecnico" aria-label="Técnico"><option value="">Técnico</option>
    <?php foreach ($tecnicos as $t): ?><option value="<?= $t['id_usuario'] ?>" <?= $sel('id_tecnico', $t['id_usuario']) ?>><?= e($t['nombre']) ?></option><?php endforeach; ?></select>
  <label class="inline">Desde <input type="date" name="desde" value="<?= $f('desde') ?>"></label>
  <label class="inline">Hasta <input type="date" name="hasta" value="<?= $f('hasta') ?>"></label>
  <button class="btn" type="submit">Buscar</button>
</form>
<?php if ($error): ?>
  <div class="flash error"><?= e($error) ?></div>
<?php elseif (!$servicios): ?>
  <div class="empty">No se encontraron servicios con los filtros indicados.</div>
<?php else: ?>
  <p class="muted"><?= count($servicios) ?> servicio(s) encontrado(s)</p>
  <table class="grid">
    <thead><tr><th>Código</th><th>Fecha</th><th>Tipo</th><th>Prioridad</th><th>Cliente</th><th>Equipo</th><th>Técnico</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($servicios as $s): ?>
      <tr><td><?= e($s['codigo']) ?></td><td><?= fecha($s['fecha_servicio']) ?></td><td><?= e($s['tipo']) ?></td>
        <td><span class="tag prio-<?= e($s['prioridad']) ?>"><?= e($s['prioridad']) ?></span></td>
        <td><?= e($s['razon_social']) ?></td><td><?= e($s['equipo_codigo'] ?? '—') ?></td><td><?= e($s['tecnico'] ?? 'Sin asignar') ?></td>
        <td><span class="tag <?= etiqueta($s['estado']) ?>"><?= e($s['estado']) ?></span></td>
        <td><a href="index.php?r=servicios/ver&id=<?= $s['id_servicio'] ?>">Ver</a></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
