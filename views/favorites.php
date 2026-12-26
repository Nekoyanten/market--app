<?php use function Market\icon; ?>
<div class="cabeza"><h1>Favoritos</h1></div>
<?php if ($products): ?><?= $this->partial('partials/grid', ['products' => $products]) ?><?php else: ?><p class="tarjeta vacio"><?= icon('favorito') ?>Toca el corazón de un producto para guardarlo aquí.</p><?php endif ?>
