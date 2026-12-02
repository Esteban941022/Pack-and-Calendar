<?php
use App\Logica\Usuario;
use App\Logica\Visita;

$esTec = Usuario::esTecnico($usuario);
$vista = $cal['vista'];
$ancla = $cal['ancla'];
$f = fn($k) => e($filtros[$k] ?? '');
$sel = fn($k, $v) => (($filtros[$k] ?? '') === (string)$v) ? 'selected' : '';
// Enlaces que conservan los filtros al cambiar de vista o de periodo
$url = fn(array $cambios) => 'index.php?' . http_build_query(array_filter(array_merge(['r' => 'visitas'], $filtros, $cambios), fn($x) => $x !== ''));
$paso = ['mes' => '1 month', 'semana' => '7 days', 'dia' => '1 day'][$vista];
$base = $vista === 'mes' ? date('Y-m-01', strtotime($ancla)) : $ancla;
$anterior = date('Y-m-d', strtotime("-$paso", strtotime($base)));
$siguiente = date('Y-m-d', strtotime("+$paso", strtotime($base)));
$t = strtotime($ancla);
$titulo = match ($vista) {
    'mes' => ucfirst(nombreMes((int)date('n', $t))) . ' ' . date('Y', $t),
    'semana' => 'Semana del ' . date('d/m/Y', strtotime($cal['inicio'])) . ' al ' . date('d/m/Y', strtotime($cal['fin'])),
    default => ucfirst(nombreDia((int)date('N', $t))) . ' ' . date('d', $t) . ' de ' . nombreMes((int)date('n', $t)) . ' de ' . date('Y', $t),
};
$porDia = [];
foreach ($cal['visitas'] as $v) {
    $porDia[$v['fecha_visita']][] = $v;
}
$cupoDia = [];
foreach ($cal['cupo'] as $c) {
    $cupoDia[$c['fecha']][] = $c['tecnico'];
}
$dias = [];
for ($d = strtotime($cal['inicio']); $d <= strtotime($cal['fin']); $d = strtotime('+1 day', $d)) {
    $dias[] = date('Y-m-d', $d);
}
$hoy = date('Y-m-d');
$chip = function (array $v, bool $detalle) {
    $txt = hora($v['hora_inicio']) . ($detalle ? '–' . hora($v['hora_fin']) : '') . ' ' . $v['codigo'];
    $sub = $detalle ? '<small>' . e($v['cliente']) . ' · ' . e($v['tecnico']) . '</small>' : '<small>' . e($v['cliente']) . '</small>';
    return '<a class="ev ' . claseEstado($v['estado']) . '" href="index.php?r=visitas/ver&id=' . (int)$v['id_visita'] . '" title="' . e($v['estado']) . '">'
        . '<b>' . e($txt) . '</b>' . $sub . '</a>';
};
?>
<div class="head">
  <div><p class="crumb">Inicio › Calendario y visitas</p><h1>Calendario de visitas</h1></div>
  <?php if (Usuario::puedeEditar($usuario)): ?>
    <a class="btn primary" id="btn-programar" href="index.php?r=visitas/nueva">+ Programar visita</a>
  <?php endif; ?>
</div>
<form class="card search" method="get" action="index.php" id="form-filtros">
  <input type="hidden" name="r" value="visitas">
  <input type="hidden" name="vista" value="<?= e($vista) ?>">
  <input type="hidden" name="fecha" value="<?= e($ancla) ?>">
  <?php if (!$esTec): ?>
  <select name="id_tecnico" aria-label="Técnico"><option value="">Todos los técnicos</option>
    <?php foreach ($tecnicos as $tc): ?><option value="<?= $tc['id_usuario'] ?>" <?= $sel('id_tecnico', $tc['id_usuario']) ?>><?= e($tc['nombre']) ?></option><?php endforeach; ?></select>
  <?php endif; ?>
  <select name="id_cliente" aria-label="Cliente"><option value="">Todos los clientes</option>
    <?php foreach ($clientes as $c): ?><option value="<?= $c['id_cliente'] ?>" <?= $sel('id_cliente', $c['id_cliente']) ?>><?= e($c['razon_social']) ?></option><?php endforeach; ?></select>
  <select name="estado" aria-label="Estado"><option value="">Todos los estados</option>
    <?php foreach (Visita::ESTADOS as $s): ?><option <?= $sel('estado', $s) ?>><?= $s ?></option><?php endforeach; ?></select>
  <label class="inline">Desde <input type="date" name="desde" value="<?= $f('desde') ?>"></label>
  <label class="inline">Hasta <input type="date" name="hasta" value="<?= $f('hasta') ?>"></label>
  <button class="btn" type="submit">Filtrar</button>
  <a class="btn" href="index.php?r=visitas&vista=<?= e($vista) ?>">Limpiar</a>
</form>
<?php if ($esTec): ?><p class="note">Rol Técnico: el calendario muestra únicamente las visitas asignadas a usted.</p><?php endif; ?>

<div class="cal-bar">
  <div class="seg" role="group" aria-label="Vista">
    <a id="vista-mes" class="<?= $vista === 'mes' ? 'on' : '' ?>" href="<?= e($url(['vista' => 'mes', 'fecha' => $ancla])) ?>">Mes</a>
    <a id="vista-semana" class="<?= $vista === 'semana' ? 'on' : '' ?>" href="<?= e($url(['vista' => 'semana', 'fecha' => $ancla])) ?>">Semana</a>
    <a id="vista-dia" class="<?= $vista === 'dia' ? 'on' : '' ?>" href="<?= e($url(['vista' => 'dia', 'fecha' => $ancla])) ?>">Día</a>
  </div>
  <div class="nav-per">
    <a class="btn" href="<?= e($url(['fecha' => $anterior])) ?>" aria-label="Periodo anterior">‹</a>
    <a class="btn" href="<?= e($url(['fecha' => $hoy])) ?>">Hoy</a>
    <a class="btn" href="<?= e($url(['fecha' => $siguiente])) ?>" aria-label="Periodo siguiente">›</a>
    <strong id="titulo-periodo"><?= e($titulo) ?></strong>
  </div>
  <div class="leyenda"><?php foreach (Visita::ESTADOS as $s): ?><span class="ev-dot <?= claseEstado($s) ?>"></span><?= $s ?> <?php endforeach; ?></div>
</div>

<?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif; ?>

<?php if ($vista === 'mes'): ?>
<div class="cal-mes" id="calendario">
  <?php foreach (['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $n): ?><div class="cal-h"><?= $n ?></div><?php endforeach; ?>
  <?php foreach ($dias as $d): $fuera = substr($d, 0, 7) !== substr($ancla, 0, 7); ?>
    <div class="cal-d<?= $fuera ? ' fuera' : '' ?><?= $d === $hoy ? ' hoy' : '' ?>" data-fecha="<?= $d ?>">
      <a class="num" href="<?= e($url(['vista' => 'dia', 'fecha' => $d])) ?>"><?= (int)substr($d, 8) ?></a>
      <?php foreach ($cupoDia[$d] ?? [] as $tc): ?><span class="cupo" title="Cupo diario completo (4 actividades)">Cupo completo · <?= e($tc) ?></span><?php endforeach; ?>
      <?php foreach ($porDia[$d] ?? [] as $v): ?><?= $chip($v, false) ?><?php endforeach; ?>
    </div>
  <?php endforeach; ?>
</div>
<?php elseif ($vista === 'semana'): ?>
<div class="cal-sem" id="calendario">
  <?php foreach ($dias as $i => $d): ?>
    <div class="cal-col<?= $d === $hoy ? ' hoy' : '' ?>" data-fecha="<?= $d ?>">
      <a class="cal-h" href="<?= e($url(['vista' => 'dia', 'fecha' => $d])) ?>"><?= ucfirst(nombreDia($i + 1)) ?> <?= date('d/m', strtotime($d)) ?></a>
      <?php foreach ($cupoDia[$d] ?? [] as $tc): ?><span class="cupo">Cupo completo · <?= e($tc) ?></span><?php endforeach; ?>
      <?php foreach ($porDia[$d] ?? [] as $v): ?><?= $chip($v, true) ?><?php endforeach; ?>
    </div>
  <?php endforeach; ?>
</div>
<?php else: ?>
<div class="cal-dia card" id="calendario" data-fecha="<?= e($ancla) ?>">
  <?php foreach ($cupoDia[$ancla] ?? [] as $tc): ?><span class="cupo">Cupo completo (4/4) · <?= e($tc) ?></span><?php endforeach; ?>
  <?php foreach ($porDia[$ancla] ?? [] as $v): ?>
    <div class="franja">
      <div class="hr"><?= hora($v['hora_inicio']) ?><br><small><?= hora($v['hora_fin']) ?></small></div>
      <?= $chip($v, true) ?>
    </div>
  <?php endforeach; ?>
  <?php if (!($porDia[$ancla] ?? [])): ?><p class="muted">Sin visitas este día.</p><?php endif; ?>
</div>
<?php endif; ?>

<h2>Visitas del periodo</h2>
<?php if (!$cal['visitas']): ?>
  <div class="empty" id="sin-visitas">No se encontraron visitas para el periodo o filtros indicados.</div>
<?php else: ?>
  <p class="muted"><?= count($cal['visitas']) ?> visita(s)</p>
  <div class="tabla-scroll">
  <table class="grid" id="tabla-visitas">
    <thead><tr><th>Código</th><th>Fecha</th><th>Franja</th><th>Cliente</th><th>Equipo / servicio</th><th>Técnico</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($cal['visitas'] as $v): ?>
      <tr><td><?= e($v['codigo']) ?></td><td><?= fecha($v['fecha_visita']) ?></td><td><?= hora($v['hora_inicio']) ?>–<?= hora($v['hora_fin']) ?></td>
        <td><?= e($v['cliente']) ?></td><td><?= e(trim(($v['codigo_equipo'] ?? '') . ' ' . ($v['codigo_servicio'] ?? '')) ?: '—') ?></td>
        <td><?= e($v['tecnico']) ?></td><td><span class="tag <?= claseEstado($v['estado']) ?>"><?= e($v['estado']) ?></span></td>
        <td><a href="index.php?r=visitas/ver&id=<?= (int)$v['id_visita'] ?>">Ver</a></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
<?php endif; ?>
