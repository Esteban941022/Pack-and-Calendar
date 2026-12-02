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
  <?php $mod = explode('/', $_GET['r'] ?? 'clientes')[0]; ?>
  <nav>
    <?php if (!\App\Logica\Usuario::esTecnico($usuario)): ?>
    <a class="<?= $mod === 'clientes' ? 'active' : '' ?>" href="index.php?r=clientes">Clientes</a>
    <a class="<?= $mod === 'equipos' ? 'active' : '' ?>" href="index.php?r=equipos">Equipos</a>
    <a class="<?= $mod === 'servicios' && ($_GET['r'] ?? '') !== 'servicios/agenda' ? 'active' : '' ?>" href="index.php?r=servicios">Servicios</a>
    <?php endif; ?>
    <a class="<?= ($_GET['r'] ?? '') === 'servicios/agenda' ? 'active' : '' ?>" href="index.php?r=servicios/agenda">Agenda técnica</a>
    <a class="<?= $mod === 'visitas' && ($_GET['r'] ?? '') !== 'visitas/agenda' ? 'active' : '' ?>" href="index.php?r=visitas">Calendario</a>
    <a class="<?= ($_GET['r'] ?? '') === 'visitas/agenda' ? 'active' : '' ?>" href="index.php?r=visitas/agenda">Agenda de visitas</a>
    <a class="<?= $mod === 'mantenimientos' ? 'active' : '' ?>" href="index.php?r=mantenimientos">Mantenimientos</a>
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
