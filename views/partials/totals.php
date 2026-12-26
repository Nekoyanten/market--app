<?php use function Market\money; ?>
<dl class="totales">
  <div><dt>Subtotal</dt><dd><?= money($totals->subtotal) ?></dd></div>
  <?php if ($totals->discount): ?><div><dt>Cupón</dt><dd class="bien">− <?= money($totals->discount) ?></dd></div><?php endif ?>
  <div><dt>Envío</dt><dd<?= $totals->shipping ? '' : ' class="bien"' ?>><?= $totals->shipping ? money($totals->shipping) : 'Gratis' ?></dd></div>
  <div class="total"><dt>Total</dt><dd><?= money($totals->total) ?></dd></div>
</dl>
