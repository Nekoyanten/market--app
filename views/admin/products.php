<?php use function Market\{e, icon}; ?>
<div class="cabeza"><h1>Productos</h1><p><?= count($products) ?> en total</p></div>
<div class="tarjeta tabla">
  <table class="editable">
    <thead><tr><th>Producto</th><th>Precio</th><th>Antes</th><th>Unidades</th><th>Visible</th><th><span class="oculto">Guardar</span></th></tr></thead>
    <tbody>
      <?php foreach ($products as $product): $form = "p{$product['id']}"; $name = e($product['name']); ?>
        <tr>
          <td><div class="persona"><img src="<?= e($product['image']) ?>" alt="" width="40" height="44" loading="lazy"><span><b><?= $name ?></b><small><?= e($product['seller_name']) ?> · <?= e($product['category_name']) ?></small></span></div></td>
          <td><input form="<?= $form ?>" type="number" name="price" min="1" value="<?= $product['price'] ?>" required aria-label="Precio de <?= $name ?>"></td>
          <td><input form="<?= $form ?>" type="number" name="previous_price" min="1" value="<?= $product['previous_price'] ?>" aria-label="Precio anterior de <?= $name ?>"></td>
          <td><input form="<?= $form ?>" type="number" name="stock" min="0" value="<?= $product['stock'] ?>" required aria-label="Unidades de <?= $name ?>"></td>
          <td><input form="<?= $form ?>" type="checkbox" name="active" value="1"<?= $product['active'] ? ' checked' : '' ?> aria-label="Mostrar <?= $name ?>"></td>
          <td><form id="<?= $form ?>" action="/admin/productos/<?= $product['id'] ?>" method="post"><?= $csrf ?><button class="boton chico">Guardar</button></form></td>
        </tr>
      <?php endforeach ?>
    </tbody>
  </table>
</div>
