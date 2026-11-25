<div class="head">
  <div><p class="crumb">Inicio › Equipos</p><h1>Equipos</h1></div>
  <?php if (\App\Logica\Usuario::puedeEditar($usuario)): ?>
    <a class="btn primary" id="btn-nuevo-equipo" href="index.php?r=equipos/nuevo">+ Nuevo equipo</a>
  <?php endif; ?>
</div>
<form class="card search" method="get" action="index.php">
  <input type="hidden" name="r" value="equipos">
  <input type="text" name="q" value="<?= e($criterio) ?>" placeholder="Buscar por código, serie, marca, modelo o cliente" aria-label="Criterio de búsqueda">
  <label class="inline">Estado
    <select name="estado"><option value="">Todos</option>
      <?php foreach (\App\Logica\Equipo::ESTADOS as $s): ?><option <?= $estado === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
    </select></label>
  <button class="btn" type="submit">Buscar</button>
</form>
<?php if ($error): ?>
  <div class="flash error"><?= e($error) ?></div>
<?php elseif (!$equipos): ?>
  <div class="empty">No se encontraron equipos con los criterios indicados.</div>
<?php else: ?>
  <p class="muted"><?= count($equipos) ?> equipo(s) encontrado(s)</p>
  <table class="grid">
    <thead><tr><th>Código</th><th>Tipo</th><th>Marca / modelo</th><th>Serie</th><th>Cliente</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($equipos as $q): ?>
      <tr><td><?= e($q['codigo']) ?></td><td><?= e($q['tipo']) ?></td><td><?= e($q['marca'] . ' ' . $q['modelo']) ?></td>
        <td><?= e($q['num_serie']) ?></td><td><?= e($q['razon_social'] ?? 'Sin asociar') ?></td>
        <td><span class="tag <?= etiqueta($q['estado']) ?>"><?= e($q['estado']) ?></span></td>
        <td><a href="index.php?r=equipos/ver&id=<?= $q['id_equipo'] ?>">Ver ficha</a></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
