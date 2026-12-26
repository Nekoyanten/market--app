<?php

use Market\Models\Orders;

use function Market\{e, icon, money};

// Lo que cada botón le dice al emprendimiento
$actions = ['preparando' => 'Empezar a preparar', 'listo' => 'Marcar como listo', 'entregado' => 'Marcar como entregado', 'cancelado' => 'Cancelar'];
?>
<div class="cabeza"><h1>Pedidos recibidos</h1></div>
<div class="filtros">
  <nav aria-label="Estado">
    <a href="/panel/pedidos"<?= $status === '' ? ' aria-current="page"' : '' ?>>Todos</a>
    <?php foreach (Orders::STATUS as $value => $label): ?><a href="/panel/pedidos?estado=<?= $value ?>"<?= $status === $value ? ' aria-current="page"' : '' ?>><?= e($label) ?></a><?php endforeach ?>
  </nav>
</div>
<?php if (!$orders): ?>
  <p class="tarjeta vacio"><?= icon('caja') ?>No hay pedidos<?= $status !== '' ? ' en este estado' : ' todavía' ?>.</p>
<?php endif ?>
<?php foreach ($orders as $order): ?>
  <article class="tarjeta pedido" id="pedido-<?= $order['order_id'] ?>">
    <header>
      <h2>Pedido <?= $order['order_id'] ?></h2>
      <span class="estado <?= e($order['status']) ?>"><?= e(Orders::STATUS[$order['status']]) ?></span>
      <small><?= (new DateTimeImmutable($order['created_at']))->format('d/m/Y, H:i') ?></small>
    </header>
    <ul class="resumen">
      <?php foreach ($order['items'] as $item): ?><li><span><?= $item['quantity'] ?> × <?= e($item['name']) ?></span><b><?= money($item['price'] * $item['quantity']) ?></b></li><?php endforeach ?>
      <li class="total"><span>Tu parte</span><b><?= money($order['amount']) ?></b></li>
    </ul>
    <p class="entrega">
      <?= icon($order['delivery'] === 'retiro' ? 'tienda' : 'envio') ?>
      <span><b><?= e("{$order['firstname']} {$order['lastname']}") ?></b> · <?= e($order['mobile']) ?><br>
      <?= $order['delivery'] === 'retiro' ? 'Lo retira en tu punto de entrega.' : 'Domicilio: ' . e($order['address']) ?></span>
    </p>
    <?php if (Orders::NEXT[$order['status']]): ?>
      <div class="acciones">
        <?php foreach (Orders::NEXT[$order['status']] as $next): ?>
          <form action="/panel/pedidos/<?= $order['order_id'] ?>" method="post"<?= $next === 'cancelado' ? ' data-confirmar="¿Cancelar tu parte del pedido ' . $order['order_id'] . '? Las unidades vuelven a estar disponibles."' : '' ?>>
            <?= $csrf ?><button class="boton chico<?= $next === 'cancelado' ? ' borde-oscuro' : '' ?>" name="status" value="<?= $next ?>"><?= e($actions[$next]) ?></button>
          </form>
        <?php endforeach ?>
      </div>
    <?php endif ?>
  </article>
<?php endforeach ?>
