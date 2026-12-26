<?php use function Market\{e, icon}; ?>
<ul class="emprendimientos">
  <?php foreach ($sellers as $seller): ?>
    <li>
      <a href="/emprendedor/<?= e($seller['slug']) ?>">
        <?php if ($seller['photo']): ?><img src="<?= e($seller['photo']) ?>" alt="" width="1200" height="600" loading="lazy"><?php else: ?><span class="sin-foto"><?= icon('tienda') ?></span><?php endif ?>
        <b><?= e($seller['name']) ?></b>
        <small><?= icon('ubicacion') ?><?= e($seller['neighborhood']) ?> · <?= $seller['products'] ?> <?= (int) $seller['products'] === 1 ? 'producto' : 'productos' ?></small>
        <span><?= e(mb_strimwidth($seller['story'], 0, 110, '…')) ?></span>
      </a>
    </li>
  <?php endforeach ?>
</ul>
