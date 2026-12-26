<?php

use Market\Models\Orders;

use function Market\{icon, money};

// Resume el avance de todas las partes en una sola etiqueta
$label = function (string $statuses): array {
    $all = explode(',', $statuses);
    $open = array_diff($all, ['entregado', 'cancelado']);

    return match (true) {
        !$open && in_array('entregado', $all, true) => ['entregado', 'Entregado'],
        !$open => ['cancelado', 'Cancelado'],
        count($open) === 1 && count($all) === 1 => [reset($open), Orders::STATUS[reset($open)]],
        default => ['preparando', 'En curso'],
    };
};
?>
<div class="cabeza"><h1>Mis pedidos</h1></div>
<?php if (!$orders): ?><p class="tarjeta vacio"><?= icon('pedidos') ?>Aquí verás tus compras.</p><?php else: ?>
  <ul class="tarjeta pedidos">
    <?php foreach ($orders as $order): [$class, $text] = $label($order['statuses']); ?>
      <li><a href="/pedidos/<?= $order['id'] ?>"><b>Pedido <?= $order['id'] ?></b><span><?= (new DateTimeImmutable($order['created_at']))->format('d/m/Y') ?></span><span class="estado <?= $class ?>"><?= $text ?></span><strong><?= money($order['total']) ?></strong><?= icon('flecha') ?></a></li>
    <?php endforeach ?>
  </ul>
<?php endif ?>
