<?php
use App\Logica\Mantenimiento;

$f = fn($k) => e($filtros[$k] ?? '');
$sel = fn($k, $v) => (($filtros[$k] ?? '') === (string)$v) ? 'selected' : '';
?>
<div class="head">
  <div><p class="crumb">Inicio › Mantenimientos › Historial por equipo</p>
    <h1><?= $hist ? 'Historial de ' . e($hist['equipo']['codigo'] . ' · ' . $hist['equipo']['tipo']) : 'Historial de mantenimiento por equipo' ?></h1></div>
  <?php if ($hist && $hist['equipo']['estado'] !== 'Dado de baja'): ?>
    <a class="btn primary" href="index.php?r=mantenimientos/nuevo&equipo=<?= (int)$idEquipo ?>">+ Registrar mantenimiento</a>
  <?php endif; ?>
</div>
<form class="card search" method="get" action="index.php" id="form-historial">
  <input type="hidden" name="r" value="mantenimientos/historial">
  <select name="equipo" aria-label="Equipo" onchange="this.form.submit()"><option value="">Seleccione el equipo…</option>
    <?php foreach ($equipos as $q): ?><option value="<?= $q['id_equipo'] ?>" <?= (int)$idEquipo === (int)$q['id_equipo'] ? 'selected' : '' ?>><?= e($q['codigo'] . ' · ' . $q['tipo'] . ' · ' . ($q['razon_social'] ?? 'Sin asociar')) ?></option><?php endforeach; ?></select>
  <?php if ($hist): ?>
  <select name="tipo" aria-label="Tipo"><option value="">Todos los tipos</option>
    <?php foreach (Mantenimiento::TIPOS as $t): ?><option <?= $sel('tipo', $t) ?>><?= $t ?></option><?php endforeach; ?></select>
  <label class="inline">Desde <input type="date" name="desde" value="<?= $f('desde') ?>"></label>
  <label class="inline">Hasta <input type="date" name="hasta" value="<?= $f('hasta') ?>"></label>
  <label class="inline"><input type="checkbox" name="anulados" value="1" <?= !empty($filtros['anulados']) ? 'checked' : '' ?>> Incluir anulados</label>
  <button class="btn" type="submit">Filtrar</button>
  <?php endif; ?>
</form>
<?php if (!$hist): ?>
  <div class="empty">Seleccione un equipo para ver su historial de mantenimientos.</div>
<?php else: $k = $hist['indicadores']; $eq = $hist['equipo']; ?>
  <p class="muted">Cliente: <?= e($eq['razon_social'] ?? 'Sin asociar') ?> · Serie <?= e($eq['num_serie']) ?> · Estado actual: <span class="tag <?= etiqueta($eq['estado']) ?>"><?= e($eq['estado']) ?></span></p>
  <div class="kpis g4" id="kpis">
    <div class="kpi"><span>Total de mantenimientos</span><strong id="kpi-total"><?= (int)$k['total'] ?></strong></div>
    <div class="kpi"><span>Preventivos</span><strong id="kpi-preventivos"><?= (int)$k['preventivos'] ?></strong></div>
    <div class="kpi"><span>Correctivos</span><strong id="kpi-correctivos"><?= (int)$k['correctivos'] ?></strong></div>
    <div class="kpi"><span>Última intervención</span><strong id="kpi-ultima"><?= $k['ultima_fecha'] ? fecha($k['ultima_fecha']) : '—' ?></strong></div>
  </div>
  <p class="note">Los indicadores no cuentan los mantenimientos anulados.</p>
  <?php if ($hist['error']): ?><div class="flash error"><?= e($hist['error']) ?></div><?php endif; ?>
  <?php if ((int)$k['total'] === 0 && !$hist['filas']): ?>
    <div class="empty" id="sin-historial">Este equipo aún no registra mantenimientos.</div>
  <?php elseif (!$hist['filas']): ?>
    <div class="empty">No se encontraron mantenimientos con los filtros indicados.</div>
  <?php else: ?>
  <table class="grid" id="tabla-historial">
    <thead><tr><th>Código</th><th>Fecha</th><th>Tipo</th><th>Técnico</th><th>Estado</th><th>Trabajo realizado</th><th>Obs.</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($hist['filas'] as $m): ?>
      <tr class="<?= $m['estado'] === 'Anulado' ? 'anulado' : '' ?>"><td><?= e($m['codigo']) ?></td><td><?= fecha($m['fecha_ejecucion']) ?></td>
        <td><span class="tag tipo-<?= e($m['tipo']) ?>"><?= e($m['tipo']) ?></span></td><td><?= e($m['tecnico']) ?></td>
        <td><span class="tag <?= etiqueta($m['estado']) ?>"><?= e($m['estado']) ?></span></td>
        <td><?= e(mb_strimwidth($m['trabajo_realizado'], 0, 70, '…')) ?></td><td><?= (int)$m['total_observaciones'] ?></td>
        <td><a href="index.php?r=mantenimientos/ver&id=<?= (int)$m['id_mantenimiento'] ?>">Ver</a></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
<?php endif; ?>
