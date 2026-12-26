<?php

use Market\Models\Orders;

use function Market\{e, icon, money};

$steps = ['nuevo', 'preparando', 'listo', 'entregado'];
?>
<div class="cabeza"><h1>Pedido <?= $order['id'] ?></h1><p><?= (new DateTimeImmutable($order['created_at']))->format('d/m/Y, H:i') ?></p></div>
<div class="pago">
  <div class="partes">
    <?php foreach ($order['parts'] as $part): $reached = array_search($part['status'], $steps, true); ?>
      <section class="tarjeta">
        <header class="parte">
          <h2><a href="/emprendedor/<?= e($part['slug']) ?>"><?= e($part['name']) ?></a></h2>
          <span class="estado <?= e($part['status']) ?>"><?= e(Orders::STATUS[$part['status']]) ?></span>
        </header>
        <?php if ($part['status'] !== 'cancelado'): ?>
          <ol class="avance" aria-label="Avance">
            <?php foreach ($steps as $i => $step): ?><li<?= $i <= $reached ? ' class="hecho"' : '' ?><?= $i === $reached ? ' aria-current="step"' : '' ?>><?= e(Orders::STATUS[$step]) ?></li><?php endforeach ?>
          </ol>
        <?php else: ?>
          <p class="mal">El emprendimiento canceló esta parte. No se cobra.</p>
        <?php endif ?>
        <ul class="lineas">
          <?php foreach ($part['items'] as $item): ?>
            <li><img src="<?= e($item['image']) ?>" alt="" width="720" height="800"><div><b><?= e($item['name']) ?></b><small><?= $item['quantity'] ?> × <?= money($item['price']) ?></small><strong><?= money($item['price'] * $item['quantity']) ?></strong></div></li>
          <?php endforeach ?>
        </ul>
        <p class="entrega"><?= icon($order['delivery'] === 'retiro' ? 'ubicacion' : 'mensaje') ?>
          <span><?= $order['delivery'] === 'retiro' ? 'Retiro: ' . e($part['pickup']) : 'Te escribirá para coordinar la entrega.' ?><br><small>Contacto: <?= e($part['phone']) ?></small></span>
        </p>
      </section>
    <?php endforeach ?>
  </div>
  <section class="tarjeta">
    <h2>Total</h2>
    <?= $this->partial('partials/totals', ['totals' => (object) $order]) ?>
    <p><b><?= $order['delivery'] === 'retiro' ? 'Lo retiras tú' : 'A domicilio' ?></b><br><?= $order['delivery'] === 'domicilio' ? e($order['address']) . '<br>' : '' ?><?= e($order['mobile']) ?></p>
    <p class="nota"><?= icon('info') ?>Es una demostración: no se cobra nada.</p>
  </section>
</div>
