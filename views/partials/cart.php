<?php

use function Market\{e, icon, money};

$items = $cart->items();
$totals = $cart->totals();
$coupon = $cart->coupon();
?>
<h2>Mi carrito<?= $items ? ' (' . $cart->count() . ')' : '' ?></h2>
<?php if (!$items): ?>
  <p class="vacio"><?= icon('bolsa') ?>Todavía no has agregado nada.</p>
<?php else: ?>
  <ul class="lineas">
    <?php foreach ($items as $item): ?>
      <li>
        <a href="/producto/<?= e($item['slug']) ?>" tabindex="-1" aria-hidden="true"><img src="<?= e($item['image']) ?>" alt="" width="720" height="800"></a>
        <div>
          <a href="/producto/<?= e($item['slug']) ?>"><b><?= e($item['name']) ?></b></a>
          <small><?= e($item['variant']) ?> · <?= e($item['seller_name']) ?></small>
          <strong><?= money($item['price']) ?></strong>
          <?php if ($item['quantity'] > $item['stock']): ?><small class="mal"><?= $item['stock'] ? "Solo quedan {$item['stock']}" : 'Se agotó' ?></small><?php endif ?>
          <form action="/carrito/cantidad" method="post" class="cantidad" data-parcial>
            <?= $csrf ?><input type="hidden" name="product_id" value="<?= $item['id'] ?>">
            <span>
              <button name="quantity" value="<?= $item['quantity'] - 1 ?>" aria-label="Quitar una unidad de <?= e($item['name']) ?>"><?= icon('menos') ?></button>
              <b><?= $item['quantity'] ?></b>
              <button name="quantity" value="<?= $item['quantity'] + 1 ?>" aria-label="Agregar una unidad de <?= e($item['name']) ?>"<?= $item['quantity'] >= min($item['stock'], $cart::MAX) ? ' disabled' : '' ?>><?= icon('mas') ?></button>
            </span>
            <button class="quitar" name="quantity" value="0" aria-label="Quitar <?= e($item['name']) ?> del carrito"><?= icon('borrar') ?></button>
          </form>
        </div>
      </li>
    <?php endforeach ?>
  </ul>
  <form action="/carrito/cupon" method="post" class="cupon" data-parcial>
    <?= $csrf ?>
    <?php if ($coupon): ?>
      <p><?= e($coupon['code']) ?>: <?= $coupon['percent'] ?> % menos</p><button name="code" value="">Quitar</button>
    <?php else: ?>
      <input name="code" placeholder="Cupón" aria-label="Cupón" maxlength="30" autocomplete="off" required><button>Aplicar</button>
    <?php endif ?>
  </form>
  <?= $this->partial('partials/totals', ['totals' => $totals]) ?>
  <?php if ($cart->shortage()): ?>
    <p class="mal">Ajusta las cantidades para continuar.</p>
  <?php else: ?>
    <a class="boton lleno" href="/pagar"><?= icon('candado') ?>Continuar<?= icon('flecha') ?></a>
  <?php endif ?>
<?php endif ?>
