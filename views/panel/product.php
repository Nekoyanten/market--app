<?php

use function Market\{e, icon};

$editing = isset($product['id']);
$field = fn (string $name, string $label, string $attributes, string $help = '', string $type = 'text') => $this->partial('partials/field', compact('name', 'label', 'attributes', 'help', 'type') + ['data' => $product, 'errors' => $errors]);
?>
<div class="cabeza"><h1><?= $editing ? 'Editar ' . e($product['name']) : 'Nuevo producto' ?></h1><a href="/panel/productos">Volver a mis productos</a></div>
<form action="/panel/productos<?= $editing ? "/{$product['id']}" : '' ?>" method="post" enctype="multipart/form-data" class="tarjeta formulario media">
  <?= $csrf ?>
  <label class="subir">
    <?php if (!empty($product['image'])): ?><img src="<?= e($product['image']) ?>" alt="Foto actual" width="720" height="800"><?php else: ?><span class="sin-foto"><?= icon('imagen') ?></span><?php endif ?>
    <span><b>Foto del producto</b>
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-vista-previa<?= $editing ? '' : ' required' ?><?= isset($errors['image']) ? ' aria-invalid="true" aria-describedby="error-image"' : '' ?>>
      <?php if (isset($errors['image'])): ?><small class="mal" id="error-image"><?= e($errors['image']) ?></small><?php else: ?><small>Con buena luz y fondo liso. JPG, PNG o WebP de hasta 5 MB; se recorta al centro.<?= $editing ? ' Deja vacío para mantener la actual.' : '' ?></small><?php endif ?>
    </span>
  </label>
  <div class="par">
    <?= $field('name', 'Nombre', ' required maxlength="60"') ?>
    <?= $field('variant', 'Color, tamaño o presentación', ' required maxlength="60"', 'Por ejemplo: 350 ml, Talla M, Verde oliva.') ?>
  </div>
  <label class="campo">Categoría
    <select name="category_id" required<?= isset($errors['category_id']) ? ' aria-invalid="true"' : '' ?>>
      <option value="">Elige una</option>
      <?php foreach ($categories as $category): ?><option value="<?= $category['id'] ?>"<?= (int) ($product['category_id'] ?? 0) === $category['id'] ? ' selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach ?>
    </select>
    <?php if (isset($errors['category_id'])): ?><small class="mal"><?= e($errors['category_id']) ?></small><?php endif ?>
  </label>
  <label class="campo">Descripción
    <textarea name="description" rows="4" maxlength="500" required<?= isset($errors['description']) ? ' aria-invalid="true"' : '' ?>><?= e($product['description'] ?? '') ?></textarea>
    <?php if (isset($errors['description'])): ?><small class="mal"><?= e($errors['description']) ?></small><?php else: ?><small>Cómo se hace, de qué material es, cómo se cuida.</small><?php endif ?>
  </label>
  <div class="par tres">
    <?= $field('price', 'Precio', ' required inputmode="numeric" maxlength="11"', 'En pesos, sin decimales.') ?>
    <?= $field('previous_price', 'Precio antes (opcional)', ' inputmode="numeric" maxlength="11"', 'Si lo rebajaste.') ?>
    <?= $field('stock', 'Unidades disponibles', ' required inputmode="numeric" maxlength="6"') ?>
  </div>
  <label class="casilla"><input type="checkbox" name="active" value="1"<?= !empty($product['active']) ? ' checked' : '' ?>>Mostrar en la feria</label>
  <button class="boton"><?= $editing ? 'Guardar cambios' : 'Publicar' ?></button>
</form>
