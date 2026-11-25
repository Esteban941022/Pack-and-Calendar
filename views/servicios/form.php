<?php
$err = fn($c) => isset($errores[$c]) ? '<span class="err">' . e($errores[$c]) . '</span>' : '';
$cls = fn($c) => isset($errores[$c]) ? ' class="invalid"' : '';
$id = (int)($datos['id_servicio'] ?? 0);
$accion = $edicion ? "index.php?r=servicios/editar&id=$id" : 'index.php?r=servicios/nuevo';
?>
<div class="head"><div><p class="crumb">Inicio › Servicios › <?= $edicion ? 'Modificar' : 'Nueva solicitud' ?></p>
  <h1><?= $edicion ? 'Modificar servicio ' . e($datos['codigo']) : 'Registrar solicitud de servicio' ?></h1></div></div>
<?php if ($errores): ?><div class="flash error">Revise los campos marcados (<?= count($errores) ?>).<?= isset($errores['general']) ? ' ' . e($errores['general']) : '' ?></div><?php endif; ?>
<form class="card form" method="post" action="<?= $accion ?>" novalidate>
  <div class="cols">
    <?php if ($edicion): ?>
      <label>Cliente<input value="<?= e($datos['razon_social']) ?>" readonly></label>
    <?php else: ?>
    <label>Cliente *
      <select name="id_cliente" id="sel-cliente"<?= $cls('id_cliente') ?> onchange="location='index.php?r=servicios/nuevo&cliente='+this.value">
        <option value="">Seleccione…</option>
        <?php foreach ($clientes as $c): ?><option value="<?= $c['id_cliente'] ?>" <?= (string)$datos['id_cliente'] === (string)$c['id_cliente'] ? 'selected' : '' ?>><?= e($c['razon_social']) ?></option><?php endforeach; ?>
      </select><?= $err('id_cliente') ?></label>
    <?php endif; ?>
    <label>Equipo<?= ' (obligatorio salvo Asesoría)' ?>
      <select name="id_equipo"<?= $cls('id_equipo') ?>><option value="">Sin equipo</option>
        <?php foreach ($equipos as $q): ?><option value="<?= $q['id_equipo'] ?>" <?= (string)($datos['id_equipo'] ?? '') === (string)$q['id_equipo'] ? 'selected' : '' ?>><?= e($q['codigo'] . ' · ' . $q['tipo'] . ' (' . $q['estado'] . ')') ?></option><?php endforeach; ?>
      </select><?= $err('id_equipo') ?></label>
    <label>Tipo de servicio *
      <select name="tipo"<?= $cls('tipo') ?>><option value="">Seleccione…</option>
        <?php foreach (\App\Logica\Servicio::TIPOS as $t): ?><option <?= ($datos['tipo'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?>
      </select><?= $err('tipo') ?></label>
    <label>Prioridad *
      <select name="prioridad"<?= $cls('prioridad') ?>>
        <?php foreach (\App\Logica\Servicio::PRIORIDADES as $p): ?><option <?= ($datos['prioridad'] ?? '') === $p ? 'selected' : '' ?>><?= $p ?></option><?php endforeach; ?>
      </select><?= $err('prioridad') ?></label>
    <label>Fecha deseada / programada
      <input type="date" name="fecha_programada" value="<?= e($datos['fecha_programada'] ?? '') ?>"<?= $cls('fecha_programada') ?>><?= $err('fecha_programada') ?></label>
    <label class="wide">Descripción de la solicitud * (mínimo 10 caracteres)
      <textarea name="descripcion"<?= $cls('descripcion') ?>><?= e($datos['descripcion'] ?? '') ?></textarea><?= $err('descripcion') ?></label>
  </div>
  <div class="actions">
    <a class="btn" href="<?= $edicion ? "index.php?r=servicios/ver&id=$id" : 'index.php?r=servicios' ?>">Cancelar</a>
    <button class="btn primary" type="submit"><?= $edicion ? 'Guardar cambios' : 'Registrar solicitud' ?></button>
  </div>
</form>
