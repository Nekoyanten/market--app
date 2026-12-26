<?php use function Market\{e, icon, money}; $saved = in_array($product['id'], $favorites, true); ?>
<article class="tarjeta ficha">
  <img src="<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>" width="720" height="800">
  <div>
    <a class="suave" href="/catalogo?categoria=<?= e($product['category']) ?>"><?= e($product['category_name']) ?></a>
    <h1><?= e($product['name']) ?></h1>
    <p class="suave"><?= e($product['variant']) ?></p>
    <p class="precio grande"><strong><?= money($product['price']) ?></strong><?php if ($product['previous_price']): ?><del><?= money($product['previous_price']) ?></del><?php endif ?></p>
    <p><?= e($product['description']) ?></p>
    <a class="hecho-por" href="/emprendedor/<?= e($product['seller_slug']) ?>"><?= icon('tienda') ?><span>Lo hace <b><?= e($product['seller_name']) ?></b><small><?= icon('ubicacion') ?><?= e($product['neighborhood']) ?></small></span><?= icon('flecha') ?></a>
    <p class="<?= $product['stock'] ? 'suave' : 'mal' ?>"><?= match (true) { $product['stock'] === 0 => 'Agotado', $product['stock'] <= 5 => "Últimas {$product['stock']} unidades", default => 'Disponible' } ?></p>
    <div class="acciones">
      <?php if ($product['stock']): ?><form action="/carrito" method="post" data-parcial><?= $csrf ?><button class="boton" name="product_id" value="<?= $product['id'] ?>"><?= icon('carrito') ?>Agregar al carrito</button></form><?php endif ?>
      <form action="/favoritos" method="post" class="corazon fijo" data-parcial><?= $csrf ?><button name="product_id" value="<?= $product['id'] ?>" aria-pressed="<?= $saved ? 'true' : 'false' ?>" aria-label="<?= e($product['name']) ?> en favoritos"><?= icon('favorito') ?></button></form>
    </div>
  </div>
</article>
<?php if ($fromSeller): ?><div class="cabeza"><h2>Más de <?= e($product['seller_name']) ?></h2><a href="/emprendedor/<?= e($product['seller_slug']) ?>">Ver el emprendimiento</a></div><?= $this->partial('partials/grid', ['products' => $fromSeller]) ?><?php endif ?>
<?php if ($related): ?><div class="cabeza"><h2>Más de <?= e(mb_strtolower($product['category_name'])) ?></h2></div><?= $this->partial('partials/grid', ['products' => $related]) ?><?php endif ?>
