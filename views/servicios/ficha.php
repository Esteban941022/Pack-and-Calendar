<?php
$s = $servicio; $id = (int)$s['id_servicio'];
$puede = \App\Logica\Usuario::puedeEditar($usuario);
$esTec = \App\Logica\Usuario::esTecnico($usuario);
$propio = $esTec && (int)$s['id_tecnico'] === (int)$usuario['id_usuario'];
$transiciones = \App\Logica\Servicio::TRANSICIONES[$s['estado']] ?? [];
if ($esTec) { $transiciones = array_values(array_diff($transiciones, ['Cancelado'])); }
$err = fn($c) => isset($errores[$c]) ? '<span class="err">' . e($errores[$c]) . '</span>' : '';
?>
<div class="head">
  <div><p class="crumb">Inicio › Servicios › Detalle</p>
    <h1><?= e($s['codigo'] . ' · ' . $s['tipo']) ?> <span class="tag <?= etiqueta($s['estado']) ?>"><?= e($s['estado']) ?></span></h1></div>
  <?php if ($puede && in_array($s['estado'], ['Pendiente', 'Programado'], true)): ?>
    <a class="btn primary" id="btn-modificar-servicio" href="index.php?r=servicios/editar&id=<?= $id ?>">Modificar</a>
  <?php endif; ?>
</div>
<div class="card">
  <dl class="data two">
    <dt>Cliente</dt><dd><?= e($s['razon_social']) ?></dd>
    <dt>Equipo</dt><dd><?= $s['id_equipo'] ? '<a href="index.php?r=equipos/ver&id=' . (int)$s['id_equipo'] . '">' . e($s['equipo_codigo'] . ' · ' . $s['equipo_tipo']) . '</a>' : '—' ?></dd>
    <dt>Prioridad</dt><dd><span class="tag prio-<?= e($s['prioridad']) ?>"><?= e($s['prioridad']) ?></span></dd>
    <dt>Técnico</dt><dd><?= e($s['tecnico'] ?? 'Sin asignar') ?></dd>
    <dt>Solicitado</dt><dd><?= fecha($s['fecha_solicitud']) ?></dd>
    <dt>Programado para</dt><dd><?= fecha($s['fecha_programada']) ?></dd>
    <dt>Inicio</dt><dd><?= fecha($s['fecha_inicio']) ?></dd>
    <dt>Finalización</dt><dd><?= fecha($s['fecha_fin']) ?></dd>
  </dl>
  <p><strong>Descripción:</strong> <?= e($s['descripcion']) ?></p>
  <?php if ($s['trabajo_realizado']): ?><p><strong>Trabajo realizado:</strong> <?= e($s['trabajo_realizado']) ?></p><?php endif; ?>
  <?php if ($s['motivo_cancelacion']): ?><p><strong>Motivo de cancelación:</strong> <?= e($s['motivo_cancelacion']) ?></p><?php endif; ?>
</div>
<div class="grid-2">
  <?php if ($puede && in_array($s['estado'], ['Pendiente', 'Programado'], true)): ?>
  <form class="card panel" method="post" action="index.php?r=servicios/asignar&id=<?= $id ?>" id="form-asignar">
    <h3><?= $s['id_tecnico'] ? 'Reasignar técnico' : 'Asignar técnico' ?></h3>
    <label>Técnico *
      <select name="id_tecnico"><option value="">Seleccione…</option>
        <?php foreach ($tecnicos as $t): ?><option value="<?= $t['id_usuario'] ?>" <?= (int)$s['id_tecnico'] === (int)$t['id_usuario'] ? 'selected' : '' ?>><?= e($t['nombre']) ?></option><?php endforeach; ?>
      </select><?= $err('id_tecnico') ?></label>
    <label>Fecha programada *<input type="date" name="fecha_programada" value="<?= e($s['fecha_programada'] ?? '') ?>"><?= $err('fecha_programada') ?></label>
    <?php if ($s['id_tecnico']): ?><label>Motivo de reasignación *<input name="motivo"><?= $err('motivo') ?></label><?php endif; ?>
    <?= $err('general') ?>
    <button class="btn primary" type="submit"><?= $s['id_tecnico'] ? 'Reasignar' : 'Asignar' ?></button>
  </form>
  <?php endif; ?>
  <?php if ($transiciones && ($puede || $propio)): ?>
  <form class="card panel" method="post" action="index.php?r=servicios/estado&id=<?= $id ?>" id="form-estado-servicio">
    <h3>Actualizar estado</h3>
    <label>Nuevo estado *
      <select name="nuevo_estado"><?php foreach ($transiciones as $t): ?><option><?= $t ?></option><?php endforeach; ?></select><?= $err('nuevo_estado') ?></label>
    <label>Observación / trabajo realizado / motivo
      <textarea name="observacion" placeholder="Obligatorio (mín. 10 caracteres) para Finalizado y Cancelado"></textarea><?= $err('observacion') ?></label>
    <button class="btn" type="submit" onclick="return confirm('¿Confirma el cambio de estado?')">Actualizar estado</button>
  </form>
  <?php endif; ?>
</div>
<h2>Historial de estados</h2>
<table class="grid small">
  <thead><tr><th>Fecha</th><th>Estado anterior</th><th>Estado nuevo</th><th>Observación</th><th>Usuario</th></tr></thead>
  <tbody>
  <?php foreach ($s['historial_estados'] as $h): ?>
    <tr><td><?= fecha($h['fecha']) ?></td><td><?= e($h['estado_anterior'] ?? '—') ?></td><td><?= e($h['estado_nuevo']) ?></td><td><?= e($h['observacion'] ?? '—') ?></td><td><?= e($h['usuario']) ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php if ($s['asignaciones']): ?>
<h2>Asignaciones</h2>
<table class="grid small">
  <thead><tr><th>Fecha</th><th>Técnico</th><th>Vigente</th><th>Motivo</th><th>Asignado por</th></tr></thead>
  <tbody>
  <?php foreach ($s['asignaciones'] as $a): ?>
    <tr><td><?= fecha($a['fecha_asignacion']) ?></td><td><?= e($a['tecnico']) ?></td><td><?= $a['vigente'] ? 'Sí' : 'No' ?></td><td><?= e($a['motivo'] ?? '—') ?></td><td><?= e($a['usuario']) ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
<?php if ($s['auditoria']): ?>
<h2>Auditoría de modificaciones</h2>
<table class="grid small">
  <thead><tr><th>Fecha</th><th>Usuario</th><th>Campo</th><th>Valor anterior</th><th>Valor nuevo</th></tr></thead>
  <tbody>
  <?php foreach ($s['auditoria'] as $a): ?>
    <tr><td><?= fecha($a['fecha']) ?></td><td><?= e($a['usuario']) ?></td><td><?= e($a['campo'] ?? '—') ?></td><td><?= e($a['valor_anterior'] ?? '—') ?></td><td><?= e($a['valor_nuevo'] ?? '—') ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
