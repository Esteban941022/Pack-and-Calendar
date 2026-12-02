<?php
use App\Logica\Usuario;
use App\Logica\Visita;

$v = $visita;
$id = (int)$v['id_visita'];
$puede = Usuario::puedeEditar($usuario);
$propia = (int)$v['id_tecnico'] === (int)$usuario['id_usuario'];
$vigente = in_array($v['estado'], Visita::ESTADOS_EDITABLES, true);
$avance = Visita::AVANCE[$v['estado']] ?? null;
$err = fn($c) => isset($errores[$c]) ? '<span class="err">' . e($errores[$c]) . '</span>' : '';
?>
<div class="head">
  <div><p class="crumb">Inicio › Calendario y visitas › Detalle</p>
    <h1><?= e($v['codigo']) ?> <span class="tag <?= claseEstado($v['estado']) ?>" id="estado-visita"><?= e($v['estado']) ?></span></h1></div>
  <div class="acciones-head">
    <?php if ($puede && $vigente): ?>
      <a class="btn" id="btn-reprogramar" href="index.php?r=visitas/reprogramar&id=<?= $id ?>">Reprogramar</a>
      <a class="btn primary" id="btn-modificar-visita" href="index.php?r=visitas/editar&id=<?= $id ?>">Modificar</a>
    <?php endif; ?>
    <?php if ($v['estado'] === 'Realizada' && $v['id_equipo'] && ($puede || $propia)): ?>
      <a class="btn primary" id="btn-registrar-mnt" href="index.php?r=mantenimientos/nuevo&visita=<?= $id ?>">+ Registrar mantenimiento</a>
    <?php endif; ?>
  </div>
</div>
<div class="card">
  <dl class="data two">
    <dt>Cliente</dt><dd><a href="index.php?r=clientes/ver&id=<?= (int)$v['id_cliente'] ?>"><?= e($v['cliente']) ?></a></dd>
    <dt>Técnico</dt><dd><?= e($v['tecnico']) ?></dd>
    <dt>Fecha</dt><dd><?= fecha($v['fecha_visita']) ?></dd>
    <dt>Franja horaria</dt><dd><?= hora($v['hora_inicio']) ?> – <?= hora($v['hora_fin']) ?></dd>
    <dt>Equipo</dt><dd><?= $v['id_equipo'] ? '<a href="index.php?r=equipos/ver&id=' . (int)$v['id_equipo'] . '">' . e($v['codigo_equipo'] . ' · ' . $v['tipo_equipo']) . '</a>' : '—' ?></dd>
    <dt>Servicio</dt><dd><?= $v['id_servicio'] ? '<a href="index.php?r=servicios/ver&id=' . (int)$v['id_servicio'] . '">' . e($v['codigo_servicio']) . '</a> (' . e($v['estado_servicio']) . ')' : '—' ?></dd>
    <dt>Dirección</dt><dd><?= e($v['direccion']) ?></dd>
    <dt>Contacto en planta</dt><dd><?= e($v['contacto_planta'] ?: '—') ?></dd>
    <dt>Registrada</dt><dd><?= fecha($v['fecha_registro']) ?></dd>
    <dt>Última actualización</dt><dd><?= fecha($v['fecha_actualizacion']) ?></dd>
  </dl>
  <?php if ($v['notas']): ?><p><strong>Notas:</strong> <?= e($v['notas']) ?></p><?php endif; ?>
  <?php if ($v['motivo_cancelacion']): ?><p><strong>Motivo de cancelación:</strong> <?= e($v['motivo_cancelacion']) ?> (<?= fecha($v['fecha_cancelacion']) ?>)</p><?php endif; ?>
</div>
<div class="grid-2">
  <?php if ($avance && ($puede || $propia)): ?>
  <form class="card panel" method="post" action="index.php?r=visitas/estado&id=<?= $id ?>" id="form-avance">
    <h3>Avance en campo</h3>
    <p class="note"><?= $avance === 'En curso' ? 'Marca el inicio de la visita en la planta del cliente.' : 'Marca la visita como realizada; luego puede registrar el mantenimiento.' ?></p>
    <button class="btn" type="submit"><?= $avance === 'En curso' ? 'Iniciar visita' : 'Marcar como realizada' ?></button>
  </form>
  <?php endif; ?>
  <?php if ($puede && $vigente): ?>
  <form class="card panel" method="post" action="index.php?r=visitas/cancelar&id=<?= $id ?>" id="form-cancelar">
    <h3>Cancelar visita</h3>
    <label>Motivo de la cancelación * (mínimo 10 caracteres)<textarea name="motivo"></textarea><?= $err('motivo') ?></label>
    <?= $err('general') ?>
    <button class="btn danger" type="submit" id="btn-cancelar-visita" onclick="return confirm('¿Confirma la cancelación de la visita?')">Confirmar cancelación</button>
  </form>
  <?php endif; ?>
</div>
<h2>Historial de reprogramaciones <a class="btn small" id="btn-historial-reprog" href="index.php?r=visitas/historial&id=<?= $id ?>">Ver historial</a></h2>
<?php if (!$v['reprogramaciones']): ?>
  <p class="muted">La visita no ha sido reprogramada.</p>
<?php else: ?>
<table class="grid small" id="tabla-reprogramaciones">
  <thead><tr><th>Fecha del cambio</th><th>Programación anterior</th><th>Nueva programación</th><th>Motivo</th><th>Usuario</th></tr></thead>
  <tbody>
  <?php foreach ($v['reprogramaciones'] as $r): ?>
    <tr><td><?= fecha($r['fecha_cambio']) ?></td>
      <td><?= fecha($r['fecha_anterior']) ?> <?= hora($r['hora_inicio_anterior']) ?>–<?= hora($r['hora_fin_anterior']) ?></td>
      <td><?= fecha($r['fecha_nueva']) ?> <?= hora($r['hora_inicio_nueva']) ?>–<?= hora($r['hora_fin_nueva']) ?></td>
      <td><?= e($r['motivo']) ?></td><td><?= e($r['usuario']) ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
<h2>Auditoría</h2>
<table class="grid small" id="tabla-auditoria">
  <thead><tr><th>Fecha</th><th>Usuario</th><th>Campo / evento</th><th>Valor anterior</th><th>Valor nuevo</th></tr></thead>
  <tbody>
  <?php foreach ($v['auditoria'] as $a): ?>
    <tr><td><?= fecha($a['fecha']) ?></td><td><?= e($a['usuario']) ?></td><td><?= e($a['campo']) ?></td><td><?= e($a['valor_anterior'] ?? '—') ?></td><td><?= e($a['valor_nuevo'] ?? '—') ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
