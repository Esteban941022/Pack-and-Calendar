<form class="card login" method="post" action="index.php?r=login">
  <div class="brand big">PACK <span>AND</span> CALENDAR</div>
  <p class="muted">Pack and Services S.A.S. · Software de programación y servicios</p>
  <?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif; ?>
  <label>Correo electrónico<input type="email" name="correo" value="<?= e($correo) ?>" required></label>
  <label>Contraseña<input type="password" name="clave" required></label>
  <button class="btn primary" type="submit">Iniciar sesión</button>
</form>
