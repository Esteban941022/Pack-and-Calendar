<?php
use App\Logica\Mantenimiento;
use App\Logica\Usuario;

$m = $mnt;
$id = (int)$m['id_mantenimiento'];
$err = fn($c) => isset($errores[$c]) ? '<span class="err">' . e($errores[$c]) . '</span>' : '';
$o = fn($c) => e((string)($obs[$c] ?? ''));
?>
<div class="head">
  <div><p class="crumb">Inicio › Mantenimientos › Ficha técnica</p>
    <h1><?= e($m['codigo']) ?> <span class="tag tipo-<?= e($m['tipo']) ?>"><?= e($m['tipo']) ?></span>
      <span class="tag <?= etiqueta($m['estado']) ?>" id="estado-mnt"><?= e($m['estado']) ?></span></h1></div>
  <div class="acciones-head">
    <a class="btn" href="index.php?r=mantenimientos/historial&equipo=<?= (int)$m['id_equipo'] ?>">Historial del equipo</a>
    <?php if (Mantenimiento::puedeModificar($m, $usuario)): ?>
      <a class="btn primary" id="btn-modificar-mnt" href="index.php?r=mantenimientos/editar&id=<?= $id ?>">Modificar</a>
    <?php endif; ?>
  </div>
</div>
<div class="card">
  <dl class="data two">
    <dt>Equipo</dt><dd><a href="index.php?r=equipos/ver&id=<?= (int)$m['id_equipo'] ?>"><?= e($m['codigo_equipo'] . ' · ' . $m['tipo_equipo']) ?></a> (<?= e($m['estado_equipo']) ?>)</dd>
    <dt>Marca / modelo / serie</dt><dd><?= e($m['marca'] . ' ' . $m['modelo'] . ' · ' . $m['num_serie']) ?></dd>
    <dt>Cliente</dt><dd><?= e($m['cliente'] ?? 'Sin asociar') ?></dd>
    <dt>Técnico responsable</dt><dd><?= e($m['tecnico']) ?></dd>
    <dt>Fecha de ejecución</dt><dd><?= fecha($m['fecha_ejecucion']) ?></dd>
    <dt>Registrado por</dt><dd><?= e($m['registrado_por']) ?> · <?= fecha($m['fecha_registro']) ?></dd>
    <dt>Servicio</dt><dd><?= $m['id_servicio'] ? '<a href="index.php?r=servicios/ver&id=' . (int)$m['id_servicio'] . '">' . e($m['codigo_servicio']) . '</a>' : '—' ?></dd>
    <dt>Visita</dt><dd><?= $m['id_visita'] ? '<a href="index.php?r=visitas/ver&id=' . (int)$m['id_visita'] . '">' . e($m['codigo_visita']) . '</a>' : '—' ?></dd>
  </dl>
  <p><strong>Trabajo realizado:</strong> <span id="trabajo"><?= e($m['trabajo_realizado']) ?></span></p>
  <?php if ($m['motivo_anulacion']): ?><p><strong>Motivo de anulación:</strong> <?= e($m['motivo_anulacion']) ?> (<?= fecha($m['fecha_anulacion']) ?>)</p><?php endif; ?>
</div>

<h2>Observaciones técnicas (<?= count($m['observaciones']) ?>)</h2>
<p class="note">Bitácora inmutable: las observaciones no se editan ni se eliminan.</p>
<div id="bitacora">
<?php foreach ($m['observaciones'] as $ob): ?>
  <article class="obs">
    <header><strong><?= e($ob['autor']) ?></strong><span><?= fecha($ob['fecha_registro']) ?></span></header>
    <?php if ($ob['fallas_detectadas']): ?><p><b>Fallas detectadas:</b> <?= e($ob['fallas_detectadas']) ?></p><?php endif; ?>
    <?php if ($ob['repuestos_usados']): ?><p><b>Repuestos usados:</b> <?= e($ob['repuestos_usados']) ?></p><?php endif; ?>
    <?php if ($ob['recomendaciones']): ?><p><b>Recomendaciones:</b> <?= e($ob['recomendaciones']) ?></p><?php endif; ?>
  </article>
<?php endforeach; ?>
<?php if (!$m['observaciones']): ?><p class="muted">Sin observaciones registradas.</p><?php endif; ?>
</div>

<div class="grid-2">
  <?php if (Mantenimiento::puedeObservar($m, $usuario)): ?>
  <form class="card panel" method="post" action="index.php?r=mantenimientos/observacion&id=<?= $id ?>" id="form-observacion">
    <h3>+ Observación</h3>
    <label>Fallas detectadas<textarea name="fallas_detectadas" maxlength="500"><?= $o('fallas_detectadas') ?></textarea></label>
    <label>Repuestos usados (opcional, máx. 300)<input name="repuestos_usados" maxlength="300" value="<?= $o('repuestos_usados') ?>"></label>
    <label>Recomendaciones<textarea name="recomendaciones" maxlength="500"><?= $o('recomendaciones') ?></textarea></label>
    <?= $err('general') ?>
    <button class="btn primary" type="submit">Guardar observación</button>
  </form>
  <?php endif; ?>
  <?php if ($m['estado'] !== 'Anulado' && Usuario::puedeEditar($usuario)): ?>
  <form class="card panel" method="post" action="index.php?r=mantenimientos/anular&id=<?= $id ?>" id="form-anular">
    <h3>Anular mantenimiento</h3>
    <p class="note">La anulación es definitiva: el registro se conserva pero deja de contar en el historial.</p>
    <label>Motivo de anulación * (mínimo 10 caracteres)<textarea name="motivo"></textarea><?= $err('motivo') ?></label>
    <button class="btn danger" type="submit" onclick="return confirm('¿Confirma la anulación?')">Confirmar anulación</button>
  </form>
  <?php endif; ?>
</div>

<h2>Historial de auditoría</h2>
<table class="grid small" id="tabla-auditoria-mnt">
  <thead><tr><th>Fecha</th><th>Usuario</th><th>Campo / evento</th><th>Valor anterior</th><th>Valor nuevo</th></tr></thead>
  <tbody>
  <?php foreach ($m['auditoria'] as $a): ?>
    <tr><td><?= fecha($a['fecha']) ?></td><td><?= e($a['usuario']) ?></td><td><?= e($a['campo']) ?></td><td><?= e($a['valor_anterior'] ?? '—') ?></td><td><?= e($a['valor_nuevo'] ?? '—') ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
