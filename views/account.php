<?php use function Market\e; ?>
<div class="cabeza"><h1>Mi cuenta</h1></div>
<form action="/cuenta" method="post" enctype="multipart/form-data" class="tarjeta formulario media">
  <?= $csrf ?>
  <?php if (isset($errors['general'])): ?><p class="mal" role="alert"><?= e($errors['general']) ?></p><?php endif ?>
  <label class="foto"><img src="<?= e($user['url_photo']) ?>" alt="Tu foto" width="72" height="72"><span>Cambiar foto<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG o WebP de hasta 5 MB.</small></span></label>
  <?= $this->partial('partials/profile', compact('data', 'errors') + ['complete' => true]) ?>
  <?= $this->partial('partials/field', ['name' => 'current_password', 'label' => 'Contraseña actual (solo para cambiar el correo)', 'type' => 'password', 'attributes' => ' autocomplete="current-password"', 'data' => [], 'errors' => $errors]) ?>
  <button class="boton">Guardar</button>
</form>
<form action="/cuenta/clave" method="post" class="tarjeta formulario media">
  <h2>Cambiar contraseña</h2>
  <?= $csrf ?>
  <div class="par">
    <?= $this->partial('partials/field', ['name' => 'old_password', 'label' => 'Actual', 'type' => 'password', 'attributes' => ' required autocomplete="current-password"', 'data' => [], 'errors' => $errors]) ?>
    <?= $this->partial('partials/field', ['name' => 'new_password', 'label' => 'Nueva', 'type' => 'password', 'attributes' => ' required minlength="10" maxlength="72" autocomplete="new-password"', 'data' => [], 'errors' => $errors]) ?>
  </div>
  <button class="boton">Cambiar</button>
</form>
