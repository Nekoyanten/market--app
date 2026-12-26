<?php

use function Market\{e, icon};

// wa.me necesita el número con el indicativo del país y sin espacios
$digits = preg_replace('/\D/', '', $store['phone']);
$whatsapp = 'https://wa.me/' . (strlen($digits) === 10 ? "57$digits" : $digits);
?>
<article class="tarjeta perfil">
  <?php if ($store['photo']): ?><img src="<?= e($store['photo']) ?>" alt="<?= e($store['name']) ?>" width="1200" height="600"><?php endif ?>
  <div>
    <h1><?= e($store['name']) ?></h1>
    <p class="suave"><?= icon('ubicacion') ?><?= e($store['neighborhood']) ?> · Lo atiende <?= e($store['firstname']) ?></p>
    <p><?= nl2br(e($store['story'])) ?></p>
    <dl class="datos">
      <div><dt><?= icon('ubicacion') ?>Retiro</dt><dd><?= e($store['pickup']) ?></dd></div>
    </dl>
    <a class="boton" href="<?= e($whatsapp) ?>" rel="noopener" target="_blank"><?= icon('mensaje') ?>Escribir por WhatsApp</a>
  </div>
</article>
<div class="cabeza"><h2>Sus productos</h2><p><?= count($products) ?> disponibles</p></div>
<?php if ($products): ?>
  <?= $this->partial('partials/grid', ['products' => $products]) ?>
<?php else: ?>
  <p class="tarjeta vacio"><?= icon('caja') ?>Está preparando sus primeros productos.</p>
<?php endif ?>
