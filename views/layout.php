<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>PACK AND CALENDAR</title>
  <link rel="stylesheet" href="css/styles.css">
</head>
<body>
<?php if ($usuario): ?>
<header class="top">
  <div class="brand">PACK <span>AND</span> CALENDAR</div>
  <nav>
    <a class="active" href="index.php?r=clientes">Clientes</a>
    <a class="off" title="Sprint 02">Equipos</a>
    <a class="off" title="Sprint 03">Servicios</a>
    <a class="off" title="Sprint 04">Calendario</a>
    <a class="off" title="Sprint 05">Mantenimientos</a>
  </nav>
  <div class="user"><?= e($usuario['nombres']) ?> · <small><?= e($usuario['rol']) ?></small>
    <a href="index.php?r=logout">Salir</a></div>
</header>
<?php endif; ?>
<main class="<?= $usuario ? 'page' : 'center' ?>">
  <?php if ($flash): ?>
    <div class="flash <?= e($flash['tipo']) ?>"><?= e($flash['mensaje']) ?></div>
  <?php endif; ?>
  <?= $contenido ?>
</main>
</body>
</html>
