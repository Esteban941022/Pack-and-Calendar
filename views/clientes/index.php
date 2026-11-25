<div class="head">
  <div><p class="crumb">Inicio › Clientes</p><h1>Clientes</h1></div>
  <?php if (\App\Logica\Usuario::puedeEditar($usuario)): ?>
    <a class="btn primary" id="btn-nuevo" href="index.php?r=clientes/nuevo">+ Nuevo cliente</a>
  <?php endif; ?>
</div>
<form class="card search" method="get" action="index.php">
  <input type="hidden" name="r" value="clientes">
  <input type="text" name="q" value="<?= e($criterio) ?>" placeholder="Buscar por documento, razón social o ciudad" aria-label="Criterio de búsqueda">
  <button class="btn" type="submit">Buscar</button>
</form>
<?php if ($error): ?>
  <div class="flash error"><?= e($error) ?></div>
<?php elseif (!$resultado['filas']): ?>
  <div class="empty">No se encontraron clientes.</div>
<?php else: ?>
  <p class="muted"><?= $resultado['total'] ?> cliente(s) encontrado(s)</p>
  <table class="grid">
    <thead><tr><th>Documento</th><th>Razón social</th><th>Ciudad</th><th>Teléfono</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($resultado['filas'] as $c): ?>
      <tr>
        <td><?= e($c['tipo_documento'] . ' ' . $c['num_documento']) ?></td>
        <td><?= e($c['razon_social']) ?></td>
        <td><?= e($c['ciudad']) ?></td>
        <td><?= e($c['telefono']) ?></td>
        <td><span class="tag <?= etiqueta($c['estado']) ?>"><?= e($c['estado']) ?></span></td>
        <td><a href="index.php?r=clientes/ver&id=<?= $c['id_cliente'] ?>">Ver ficha</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php if ($resultado['paginas'] > 1): ?>
  <div class="pager">
    <?php for ($i = 1; $i <= $resultado['paginas']; $i++): ?>
      <a class="<?= $i === $pagina ? 'on' : '' ?>" href="index.php?r=clientes&q=<?= urlencode($criterio) ?>&p=<?= $i ?>"><?= $i ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
<?php endif; ?>
