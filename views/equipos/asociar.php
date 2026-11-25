<?php
$id = (int)$equipo['id_equipo'];
$err = fn($c) => isset($errores[$c]) ? '<span class="err">' . e($errores[$c]) . '</span>' : '';
$cls = fn($c) => isset($errores[$c]) ? ' class="invalid"' : '';
?>
<div class="head"><div><p class="crumb">Inicio › Equipos › Asociar a cliente</p>
  <h1>Asociar <?= e($equipo['codigo'] . ' · ' . $equipo['tipo']) ?></h1></div></div>
<?php if ($errores): ?><div class="flash error"><?= e($errores['general'] ?? 'Revise los campos marcados.') ?></div><?php endif; ?>
<form class="card form" method="post" action="index.php?r=equipos/asociar&id=<?= $id ?>" novalidate>
  <p class="note">Cliente actual: <strong><?= e($equipo['razon_social'] ?? 'Sin asociar') ?></strong>. Si el equipo ya tiene cliente, la reasignación exige un motivo (mínimo 10 caracteres) y la asociación anterior queda cerrada en el histórico.</p>
  <div class="cols">
    <label>Cliente destino *
      <select name="id_cliente"<?= $cls('id_cliente') ?>><option value="">Seleccione…</option>
        <?php foreach ($clientes as $c): if ((int)$c['id_cliente'] === (int)$equipo['id_cliente']) continue; ?>
          <option value="<?= $c['id_cliente'] ?>" <?= (string)$datos['id_cliente'] === (string)$c['id_cliente'] ? 'selected' : '' ?>><?= e($c['razon_social']) ?></option>
        <?php endforeach; ?>
      </select><?= $err('id_cliente') ?></label>
    <label>Motivo<?= $equipo['id_cliente'] ? ' *' : '' ?>
      <input name="motivo" value="<?= e($datos['motivo'] ?? '') ?>"<?= $cls('motivo') ?>><?= $err('motivo') ?></label>
  </div>
  <div class="actions">
    <a class="btn" href="index.php?r=equipos/ver&id=<?= $id ?>">Cancelar</a>
    <button class="btn primary" type="submit">Asociar</button>
  </div>
</form>
