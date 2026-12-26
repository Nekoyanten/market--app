<?php use function Market\{e, icon, money}; ?>
<ul class="productos">
  <?php foreach ($products as $product): $saved = in_array($product['id'], $favorites, true); ?>
    <li class="producto">
      <a href="/producto/<?= e($product['slug']) ?>">
        <img src="<?= e($product['image']) ?>" alt="" width="720" height="800" loading="lazy">
        <b><?= e($product['name']) ?></b><small><?= e($product['variant']) ?></small><small class="hecho"><?= icon('tienda') ?><?= e($product['seller_name']) ?></small>
        <span class="precio"><strong><?= money($product['price']) ?></strong><?php if ($product['previous_price']): ?><del><?= money($product['previous_price']) ?></del><?php endif ?></span>
      </a>
      <?php if ($product['previous_price']): ?><span class="etiqueta">−<?= round(100 - $product['price'] * 100 / $product['previous_price']) ?> %</span><?php endif ?>
      <form action="/favoritos" method="post" class="corazon" data-parcial><?= $csrf ?><button name="product_id" value="<?= $product['id'] ?>" aria-pressed="<?= $saved ? 'true' : 'false' ?>" aria-label="<?= e($product['name']) ?> en favoritos"><?= icon('favorito') ?></button></form>
      <form action="/carrito" method="post" data-parcial><?= $csrf ?>
        <?php if ($product['stock']): ?><button class="agregar" name="product_id" value="<?= $product['id'] ?>" aria-label="Agregar <?= e($product['name']) ?> al carrito"><?= icon('carrito') ?></button><?php else: ?><small class="mal">Agotado</small><?php endif ?>
      </form>
    </li>
  <?php endforeach ?>
</ul>
