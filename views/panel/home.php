<?php use function Market\{e, icon, money}; ?>
<div class="cabeza"><h1><?= e($seller['name']) ?></h1><a class="boton chico" href="/emprendedor/<?= e($seller['slug']) ?>">Ver mi página pública<?= icon('flecha') ?></a></div>

<ul class="impacto panel">
  <li><a href="/panel/pedidos?estado=nuevo"><b><?= $counts['nuevo'] ?></b><span>pedidos nuevos</span></a></li>
  <li><a href="/panel/pedidos?estado=preparando"><b><?= $counts['preparando'] + $counts['listo'] ?></b><span>por entregar</span></a></li>
  <li><a href="/panel/productos"><b><?= $products ?></b><span>productos a la venta</span></a></li>
  <li><b><?= money($counts['sold']) ?></b><span>vendido y entregado</span></li>
</ul>

<div class="pago">
  <section class="tarjeta">
    <div class="cabeza"><h2>Pedidos por atender</h2><a href="/panel/pedidos">Ver todos</a></div>
    <?php if ($pending): ?>
      <ul class="lista">
        <?php foreach ($pending as $order): ?>
          <li><a href="/panel/pedidos?estado=nuevo#pedido-<?= $order['order_id'] ?>"><b>Pedido <?= $order['order_id'] ?></b><span><?= e($order['firstname']) ?> · <?= $order['delivery'] === 'retiro' ? 'Retira' : 'Domicilio' ?></span><strong><?= money($order['amount']) ?></strong></a></li>
        <?php endforeach ?>
      </ul>
    <?php else: ?>
      <p class="vacio"><?= icon('listo') ?>No tienes pedidos nuevos.</p>
    <?php endif ?>
  </section>
  <section class="tarjeta">
    <h2>Atajos</h2>
    <ul class="atajos">
      <li><a href="/panel/productos/nuevo"><?= icon('mas') ?>Publicar un producto</a></li>
      <li><a href="/panel/tienda"><?= icon('imagen') ?>Cambiar foto e historia</a></li>
      <li><a href="/panel/pedidos"><?= icon('caja') ?>Pedidos recibidos</a></li>
    </ul>
    <?php if ($low): ?>
      <h2 class="separado">Quedan pocas unidades</h2>
      <ul class="lista">
        <?php foreach ($low as $product): ?><li><a href="/panel/productos/<?= $product['id'] ?>"><b><?= e($product['name']) ?></b><span class="<?= $product['stock'] ? '' : 'mal' ?>"><?= $product['stock'] ? "{$product['stock']} " . ($product['stock'] === 1 ? 'unidad' : 'unidades') : 'Agotado' ?></span></a></li><?php endforeach ?>
      </ul>
    <?php endif ?>
  </section>
</div>
