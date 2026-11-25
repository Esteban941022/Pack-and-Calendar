<?php
$err = fn($c) => isset($errores[$c]) ? '<span class="err">' . e($errores[$c]) . '</span>' : '';
$cls = fn($c) => isset($errores[$c]) ? ' class="invalid"' : '';
$accion = $edicion ? 'index.php?r=clientes/editar&id=' . (int)$datos['id_cliente'] : 'index.php?r=clientes/nuevo';
?>
<div class="head">
  <div><p class="crumb">Inicio › Clientes › <?= $edicion ? 'Modificar' : 'Nuevo' ?></p>
  <h1><?= $edicion ? 'Modificar información del cliente' : 'Registrar cliente' ?></h1></div>
</div>
<?php if ($errores): ?><div class="flash error">Revise los campos marcados (<?= count($errores) ?>).</div><?php endif; ?>
<form class="card form" method="post" action="<?= $accion ?>" novalidate>
  <div class="cols">
    <label>Tipo de documento *
      <select name="tipo_documento"<?= $cls('tipo_documento') ?> <?= $edicion ? 'disabled' : '' ?>>
        <?php foreach (\App\Logica\Validacion::TIPOS_DOCUMENTO as $t): ?>
          <option <?= ($datos['tipo_documento'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option>
        <?php endforeach; ?>
      </select><?= $err('tipo_documento') ?></label>
    <label>Número de documento *
      <input name="num_documento" value="<?= e($datos['num_documento'] ?? '') ?>"<?= $cls('num_documento') ?> <?= $edicion ? 'readonly' : '' ?>><?= $err('num_documento') ?></label>
    <label class="wide">Razón social / nombre *
      <input name="razon_social" value="<?= e($datos['razon_social'] ?? '') ?>"<?= $cls('razon_social') ?>><?= $err('razon_social') ?></label>
    <label>Nombre de contacto
      <input name="nombre_contacto" value="<?= e($datos['nombre_contacto'] ?? '') ?>"<?= $cls('nombre_contacto') ?>><?= $err('nombre_contacto') ?></label>
    <label>Teléfono *
      <input name="telefono" value="<?= e($datos['telefono'] ?? '') ?>"<?= $cls('telefono') ?>><?= $err('telefono') ?></label>
    <label>Correo electrónico *
      <input name="correo" value="<?= e($datos['correo'] ?? '') ?>"<?= $cls('correo') ?>><?= $err('correo') ?></label>
    <label>Ciudad *
      <input name="ciudad" value="<?= e($datos['ciudad'] ?? '') ?>"<?= $cls('ciudad') ?>><?= $err('ciudad') ?></label>
    <label class="wide">Dirección *
      <input name="direccion" value="<?= e($datos['direccion'] ?? '') ?>"<?= $cls('direccion') ?>><?= $err('direccion') ?></label>
    <?php if ($edicion): ?>
    <label>Estado
      <select name="estado"<?= $cls('estado') ?>>
        <?php foreach (['Activo', 'Inactivo'] as $s): ?>
          <option <?= $datos['estado'] === $s ? 'selected' : '' ?>><?= $s ?></option>
        <?php endforeach; ?>
      </select><?= $err('estado') ?></label>
    <?php endif; ?>
  </div>
  <div class="actions">
    <a class="btn" href="<?= $edicion ? 'index.php?r=clientes/ver&id=' . (int)$datos['id_cliente'] : 'index.php?r=clientes' ?>">Cancelar</a>
    <button class="btn primary" type="submit"<?= $edicion ? ' onclick="return confirm(\'¿Confirma guardar los cambios?\')"' : '' ?>><?= $edicion ? 'Guardar cambios' : 'Guardar' ?></button>
  </div>
</form>
