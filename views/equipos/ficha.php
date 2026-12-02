<?php $id = (int)$equipo['id_equipo']; $editable = \App\Logica\Usuario::puedeEditar($usuario) && $equipo['estado'] !== 'Dado de baja'; ?>
<div class="head">
  <div><p class="crumb">Inicio › Equipos › Ficha</p>
    <h1><?= e($equipo['codigo'] . ' · ' . $equipo['tipo']) ?> <span class="tag <?= etiqueta($equipo['estado']) ?>"><?= e($equipo['estado']) ?></span></h1></div>
  <div>
  <?php if ($editable): ?>
    <a class="btn" id="btn-asociar" href="index.php?r=equipos/asociar&id=<?= $id ?>">Asociar a cliente</a>
    <a class="btn primary" id="btn-modificar-equipo" href="index.php?r=equipos/editar&id=<?= $id ?>">Modificar</a>
  <?php endif; ?>
  </div>
</div>
<div class="tabs">
  <a class="on" href="index.php?r=equipos/ver&id=<?= $id ?>">Datos</a>
  <a href="index.php?r=equipos/historial&id=<?= $id ?>">Historial técnico</a>
  <a href="index.php?r=mantenimientos/historial&equipo=<?= $id ?>" id="tab-mnt">Mantenimientos</a>
</div>
<div class="card">
  <dl class="data two">
    <dt>Código</dt><dd><?= e($equipo['codigo']) ?></dd>
    <dt>Número de serie</dt><dd><?= e($equipo['num_serie']) ?></dd>
    <dt>Marca</dt><dd><?= e($equipo['marca']) ?></dd>
    <dt>Modelo</dt><dd><?= e($equipo['modelo']) ?></dd>
    <dt>Ubicación</dt><dd><?= e($equipo['ubicacion'] ?: '—') ?></dd>
    <dt>Fecha de instalación</dt><dd><?= fecha($equipo['fecha_instalacion']) ?></dd>
    <dt>Cliente</dt><dd><?= $equipo['id_cliente'] ? '<a href="index.php?r=clientes/ver&id=' . (int)$equipo['id_cliente'] . '">' . e($equipo['razon_social']) . '</a>' : 'Sin asociar' ?></dd>
    <dt>Ciudad</dt><dd><?= e($equipo['ciudad'] ?? '—') ?></dd>
    <dt>Registrado</dt><dd><?= fecha($equipo['fecha_registro']) ?></dd>
    <dt>Última actualización</dt><dd><?= fecha($equipo['fecha_actualizacion']) ?></dd>
    <?php if ($equipo['motivo_baja']): ?><dt>Motivo de baja</dt><dd><?= e($equipo['motivo_baja']) ?></dd><?php endif; ?>
  </dl>
</div>
<p class="acciones-head">
<?php if ($equipo['estado'] !== 'Dado de baja' && \App\Logica\Usuario::puedeEditar($usuario)): ?>
  <a class="btn" href="index.php?r=servicios/nuevo&cliente=<?= (int)$equipo['id_cliente'] ?>&equipo=<?= $id ?>">+ Solicitar servicio para este equipo</a>
<?php endif; ?>
  <a class="btn" id="btn-historial-mnt" href="index.php?r=mantenimientos/historial&equipo=<?= $id ?>">Ver historial de mantenimientos</a>
<?php if ($equipo['estado'] !== 'Dado de baja'): ?>
  <a class="btn" href="index.php?r=mantenimientos/nuevo&equipo=<?= $id ?>">+ Registrar mantenimiento</a>
<?php endif; ?>
</p>
<?php if ($auditoria): ?>
<h2>Auditoría de cambios</h2>
<table class="grid small">
  <thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Campo</th><th>Valor anterior</th><th>Valor nuevo</th></tr></thead>
  <tbody>
  <?php foreach ($auditoria as $a): ?>
    <tr><td><?= fecha($a['fecha']) ?></td><td><?= e($a['usuario']) ?></td>
      <td><?= e(['Creacion' => 'Creación', 'Modificacion' => 'Modificación', 'Asociacion' => 'Asociación', 'Baja' => 'Baja'][$a['accion']] ?? $a['accion']) ?></td>
      <td><?= e($a['campo'] ?? '—') ?></td><td><?= e($a['valor_anterior'] ?? '—') ?></td><td><?= e($a['valor_nuevo'] ?? '—') ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
