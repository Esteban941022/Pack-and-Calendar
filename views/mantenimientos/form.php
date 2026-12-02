<?php
use App\Logica\Mantenimiento;
use App\Logica\Usuario;

$err = fn($c) => isset($errores[$c]) ? '<span class="err">' . e($errores[$c]) . '</span>' : '';
$cls = fn($c) => isset($errores[$c]) ? ' class="invalid"' : '';
$val = fn($c) => e((string)($datos[$c] ?? ''));
$id = (int)($datos['id_mantenimiento'] ?? 0);
$esTec = Usuario::esTecnico($usuario);
$accion = $edicion ? "index.php?r=mantenimientos/editar&id=$id" : 'index.php?r=mantenimientos/nuevo' . (!empty($precarga) ? '&visita=' . (int)$precarga['id_visita'] : '');
$estados = $edicion && $datos['estado'] === 'Finalizado' ? ['Finalizado'] : ['En ejecución', 'Finalizado'];
?>
<div class="head"><div><p class="crumb">Inicio › Mantenimientos › <?= $edicion ? 'Modificar' : 'Nuevo' ?></p>
  <h1><?= $edicion ? 'Modificar mantenimiento ' . e($datos['codigo']) : 'Registrar mantenimiento' ?></h1></div></div>
<?php if ($errores): ?><div class="flash error">Revise los campos marcados (<?= count($errores) ?>).<?= isset($errores['general']) ? ' ' . e($errores['general']) : '' ?></div><?php endif; ?>
<?php if (!empty($precarga)): ?><p class="note" id="precarga">Datos precargados desde la visita <?= e($precarga['codigo_visita']) ?> (<?= e($precarga['cliente']) ?>).</p><?php endif; ?>
<form class="card form" method="post" action="<?= $accion ?>" novalidate id="form-mnt">
  <div class="cols">
    <?php if ($edicion): ?>
      <label>Código<input value="<?= $val('codigo') ?>" readonly></label>
      <label>Equipo<input value="<?= e($datos['codigo_equipo'] . ' · ' . $datos['tipo_equipo']) ?>" readonly></label>
    <?php else: ?>
      <label class="wide">Equipo * (no se listan equipos dados de baja)
        <select name="id_equipo"<?= $cls('id_equipo') ?> onchange="location='index.php?r=mantenimientos/nuevo&equipo='+this.value">
          <option value="">Seleccione…</option>
          <?php foreach ($equipos as $q): ?><option value="<?= $q['id_equipo'] ?>" <?= (string)$datos['id_equipo'] === (string)$q['id_equipo'] ? 'selected' : '' ?>><?= e($q['codigo'] . ' · ' . $q['tipo'] . ' · ' . ($q['razon_social'] ?? 'Sin asociar') . ' (' . $q['estado'] . ')') ?></option><?php endforeach; ?>
        </select><?= $err('id_equipo') ?></label>
      <label>Servicio vinculado (opcional)
        <select name="id_servicio"<?= $cls('id_servicio') ?>><option value="">Sin servicio</option>
          <?php foreach ($servicios as $s): ?><option value="<?= $s['id_servicio'] ?>" <?= (string)($datos['id_servicio'] ?? '') === (string)$s['id_servicio'] ? 'selected' : '' ?>><?= e($s['codigo'] . ' · ' . $s['tipo'] . ' (' . $s['estado'] . ')') ?></option><?php endforeach; ?>
        </select><?= $err('id_servicio') ?></label>
      <label>Visita vinculada (opcional)
        <select name="id_visita"<?= $cls('id_visita') ?>><option value="">Sin visita</option>
          <?php foreach ($visitas as $v): ?><option value="<?= $v['id_visita'] ?>" <?= (string)($datos['id_visita'] ?? '') === (string)$v['id_visita'] ? 'selected' : '' ?>><?= e($v['codigo'] . ' · ' . fecha($v['fecha_visita']) . ' (' . $v['estado'] . ')') ?></option><?php endforeach; ?>
        </select><?= $err('id_visita') ?></label>
      <label>Técnico responsable *
        <?php if ($esTec): ?>
          <input value="<?= e($usuario['nombres'] . ' ' . $usuario['apellidos']) ?>" readonly><input type="hidden" name="id_tecnico" value="<?= (int)$usuario['id_usuario'] ?>">
        <?php else: ?>
          <select name="id_tecnico"<?= $cls('id_tecnico') ?>><option value="">Seleccione…</option>
            <?php foreach ($tecnicos as $t): ?><option value="<?= $t['id_usuario'] ?>" <?= (string)($datos['id_tecnico'] ?? '') === (string)$t['id_usuario'] ? 'selected' : '' ?>><?= e($t['nombre']) ?></option><?php endforeach; ?>
          </select>
        <?php endif; ?><?= $err('id_tecnico') ?></label>
    <?php endif; ?>
    <label>Tipo *
      <select name="tipo"<?= $cls('tipo') ?>><option value="">Seleccione…</option>
        <?php foreach (Mantenimiento::TIPOS as $t): ?><option <?= ($datos['tipo'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?>
      </select><?= $err('tipo') ?></label>
    <label>Fecha de ejecución *<input type="date" name="fecha_ejecucion" max="<?= date('Y-m-d') ?>" value="<?= $val('fecha_ejecucion') ?>"<?= $cls('fecha_ejecucion') ?>><?= $err('fecha_ejecucion') ?></label>
    <label>Estado *
      <select name="estado"<?= $cls('estado') ?>>
        <?php foreach ($estados as $t): ?><option <?= ($datos['estado'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?>
      </select><?= $err('estado') ?></label>
    <label class="wide">Trabajo realizado * (mínimo 10 caracteres)<textarea name="trabajo_realizado" maxlength="600"<?= $cls('trabajo_realizado') ?>><?= $val('trabajo_realizado') ?></textarea><?= $err('trabajo_realizado') ?></label>
  </div>
  <div class="actions">
    <a class="btn" href="<?= $edicion ? "index.php?r=mantenimientos/ver&id=$id" : 'index.php?r=mantenimientos' ?>">Cancelar</a>
    <button class="btn primary" type="submit"><?= $edicion ? 'Guardar cambios' : 'Guardar mantenimiento' ?></button>
  </div>
</form>
