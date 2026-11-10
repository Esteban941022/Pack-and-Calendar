<?php $id = (int)$cliente['id_cliente']; ?>
<div class="head">
  <div><p class="crumb">Inicio › Clientes › Ficha</p>
    <h1><?= e($cliente['razon_social']) ?> <span class="tag <?= etiqueta($cliente['estado']) ?>"><?= e($cliente['estado']) ?></span></h1></div>
  <?php if (\App\Models\Usuario::puedeEditar($usuario)): ?>
    <a class="btn primary" id="btn-modificar" href="index.php?r=clientes/editar&id=<?= $id ?>">Modificar</a>
  <?php endif; ?>
</div>
<div class="tabs">
  <a class="on" href="index.php?r=clientes/ver&id=<?= $id ?>">Datos</a>
  <a href="index.php?r=clientes/equipos&id=<?= $id ?>">Equipos (<?= $totalEquipos ?>)</a>
  <a href="index.php?r=clientes/historial&id=<?= $id ?>">Historial</a>
</div>
<div class="card">
  <dl class="data">
    <dt>Documento</dt><dd><?= e($cliente['tipo_documento'] . ' ' . $cliente['num_documento']) ?></dd>
    <dt>Contacto</dt><dd><?= e($cliente['nombre_contacto'] ?: '—') ?></dd>
    <dt>Teléfono</dt><dd><?= e($cliente['telefono']) ?></dd>
    <dt>Correo</dt><dd><?= e($cliente['correo']) ?></dd>
    <dt>Dirección</dt><dd><?= e($cliente['direccion']) ?></dd>
    <dt>Ciudad</dt><dd><?= e($cliente['ciudad']) ?></dd>
    <dt>Fecha de registro</dt><dd><?= fecha($cliente['fecha_registro']) ?></dd>
    <dt>Última actualización</dt><dd><?= fecha($cliente['fecha_actualizacion']) ?></dd>
  </dl>
</div>
<?php if ($auditoria): ?>
<h2>Auditoría de cambios</h2>
<table class="grid small">
  <thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Campo</th><th>Valor anterior</th><th>Valor nuevo</th></tr></thead>
  <tbody>
  <?php foreach ($auditoria as $a): ?>
    <tr><td><?= fecha($a['fecha']) ?></td><td><?= e($a['usr_nombres'] . ' ' . $a['usr_apellidos']) ?></td>
      <td><?= $a['accion'] === 'Creacion' ? 'Creación' : 'Modificación' ?></td><td><?= e($a['campo'] ?? '—') ?></td>
      <td><?= e($a['valor_anterior'] ?? '—') ?></td><td><?= e($a['valor_nuevo'] ?? '—') ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
