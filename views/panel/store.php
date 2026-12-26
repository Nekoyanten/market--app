<?php

use function Market\{e, icon};

$field = fn (string $name, string $label, string $attributes, string $help = '', string $type = 'text') => $this->partial('partials/field', compact('name', 'label', 'attributes', 'help', 'type') + ['data' => $data, 'errors' => $errors]);
?>
<div class="cabeza"><h1>Mi emprendimiento</h1><a href="/emprendedor/<?= e($seller['slug']) ?>">Ver mi página pública</a></div>
<form action="/panel/tienda" method="post" enctype="multipart/form-data" class="tarjeta formulario media">
  <?= $csrf ?>
  <label class="subir ancha">
    <?php if ($seller['photo']): ?><img src="<?= e($seller['photo']) ?>" alt="Foto actual" width="1200" height="600"><?php else: ?><span class="sin-foto"><?= icon('imagen') ?></span><?php endif ?>
    <span><b>Foto de portada</b>
      <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-vista-previa<?= isset($errors['photo']) ? ' aria-invalid="true" aria-describedby="error-photo"' : '' ?>>
      <?php if (isset($errors['photo'])): ?><small class="mal" id="error-photo"><?= e($errors['photo']) ?></small><?php else: ?><small>Tu taller, tu puesto o tus productos. JPG, PNG o WebP de hasta 5 MB; se recorta a 2:1.</small><?php endif ?>
    </span>
  </label>
  <div class="par">
    <?= $field('name', 'Nombre', ' required maxlength="60"') ?>
    <?= $field('neighborhood', 'Barrio', ' required maxlength="60"') ?>
  </div>
  <label class="campo">Qué haces y por qué
    <textarea name="story" rows="5" maxlength="600" required<?= isset($errors['story']) ? ' aria-invalid="true"' : '' ?>><?= e($data['story'] ?? '') ?></textarea>
    <?php if (isset($errors['story'])): ?><small class="mal"><?= e($errors['story']) ?></small><?php endif ?>
  </label>
  <div class="par">
    <?= $field('phone', 'Teléfono o WhatsApp', ' required maxlength="20" autocomplete="tel"', '', 'tel') ?>
    <?= $field('pickup', 'Dónde y cuándo retirar', ' required maxlength="200"') ?>
  </div>
  <p class="nota"><?= icon('info') ?>Tu enlace público es /emprendedor/<?= e($seller['slug']) ?> y no cambia aunque cambies el nombre.</p>
  <button class="boton">Guardar</button>
</form>
