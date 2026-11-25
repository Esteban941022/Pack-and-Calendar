<?php
$err = fn($c) => isset($errores[$c]) ? '<span class="err">' . e($errores[$c]) . '</span>' : '';
$cls = fn($c) => isset($errores[$c]) ? ' class="invalid"' : '';
$id = (int)($datos['id_equipo'] ?? 0);
$accion = $edicion ? "index.php?r=equipos/editar&id=$id" : 'index.php?r=equipos/nuevo';
$tipos = ['Banda transportadora', 'Dosificadora', 'Empacadora vertical', 'Encartonadora', 'Etiquetadora', 'Inyectora de plástico',
          'Pasteurizador', 'Selladora de bandejas', 'Termoformadora', 'Otro'];
if (($datos['tipo'] ?? '') !== '' && !in_array($datos['tipo'], $tipos, true)) { $tipos[] = $datos['tipo']; }
?>
<div class="head"><div><p class="crumb">Inicio › Equipos › <?= $edicion ? 'Modificar' : 'Nuevo' ?></p>
  <h1><?= $edicion ? 'Modificar equipo ' . e($datos['codigo']) : 'Registrar equipo' ?></h1></div></div>
<?php if ($errores): ?><div class="flash error">Revise los campos marcados (<?= count($errores) ?>).<?= isset($errores['general']) ? ' ' . e($errores['general']) : '' ?></div><?php endif; ?>
<form class="card form" method="post" action="<?= $accion ?>" novalidate>
  <input type="hidden" name="accion" value="datos">
  <div class="cols">
    <label>Tipo de equipo *
      <select name="tipo"<?= $cls('tipo') ?>><option value="">Seleccione…</option>
        <?php foreach ($tipos as $t): ?><option <?= ($datos['tipo'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?>
      </select><?= $err('tipo') ?></label>
    <label>Número de serie *
      <input name="num_serie" value="<?= e($datos['num_serie'] ?? '') ?>"<?= $cls('num_serie') ?> <?= $edicion ? 'readonly' : '' ?>><?= $err('num_serie') ?></label>
    <label>Marca *<input name="marca" value="<?= e($datos['marca'] ?? '') ?>"<?= $cls('marca') ?>><?= $err('marca') ?></label>
    <label>Modelo *<input name="modelo" value="<?= e($datos['modelo'] ?? '') ?>"<?= $cls('modelo') ?>><?= $err('modelo') ?></label>
    <label>Ubicación en planta<input name="ubicacion" value="<?= e($datos['ubicacion'] ?? '') ?>"<?= $cls('ubicacion') ?>><?= $err('ubicacion') ?></label>
    <label>Fecha de instalación<input type="date" name="fecha_instalacion" value="<?= e($datos['fecha_instalacion'] ?? '') ?>"<?= $cls('fecha_instalacion') ?>><?= $err('fecha_instalacion') ?></label>
    <?php if (!$edicion): ?>
    <label class="wide">Cliente propietario (opcional)
      <select name="id_cliente"<?= $cls('id_cliente') ?>><option value="">Sin asociar</option>
        <?php foreach ($clientes as $c): ?><option value="<?= $c['id_cliente'] ?>" <?= (string)($datos['id_cliente'] ?? '') === (string)$c['id_cliente'] ? 'selected' : '' ?>><?= e($c['razon_social']) ?></option><?php endforeach; ?>
      </select><?= $err('id_cliente') ?></label>
    <?php endif; ?>
  </div>
  <div class="actions">
    <a class="btn" href="<?= $edicion ? "index.php?r=equipos/ver&id=$id" : 'index.php?r=equipos' ?>">Cancelar</a>
    <button class="btn primary" type="submit"><?= $edicion ? 'Guardar cambios' : 'Guardar' ?></button>
  </div>
</form>
<?php if ($edicion && $datos['estado'] !== 'Dado de baja'): ?>
<form class="card panel" method="post" action="<?= $accion ?>" id="form-estado">
  <h3>Cambiar estado (actual: <span class="tag <?= etiqueta($datos['estado']) ?>"><?= e($datos['estado']) ?></span>)</h3>
  <input type="hidden" name="accion" value="estado">
  <div class="cols">
    <label>Nuevo estado *
      <select name="nuevo_estado"<?= $cls('nuevo_estado') ?>><option value="">Seleccione…</option>
        <?php foreach (\App\Logica\Equipo::TRANSICIONES[$datos['estado']] as $s): ?><option><?= $s ?></option><?php endforeach; ?>
      </select><?= $err('nuevo_estado') ?></label>
    <label>Motivo (obligatorio para dar de baja)
      <input name="motivo" value=""<?= $cls('motivo') ?>><?= $err('motivo') ?></label>
  </div>
  <div class="actions"><button class="btn danger" type="submit" onclick="return confirm('¿Confirma el cambio de estado del equipo?')">Cambiar estado</button></div>
</form>
<?php endif; ?>
