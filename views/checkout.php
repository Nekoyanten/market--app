<?php

use function Market\{e, icon, money};

$home = $cart->totals(true);
$pickup = $cart->totals(false);
?>
<div class="cabeza"><h1>Confirmar pedido</h1></div>
<div class="pago">
  <form action="/pagar" method="post" class="tarjeta formulario">
    <?= $csrf ?><input type="hidden" name="amount" value="<?= $home->subtotal - $home->discount ?>">
    <?php if (isset($errors['general'])): ?><p class="mal" role="alert"><?= e($errors['general']) ?></p><?php endif ?>
    <fieldset class="opciones">
      <legend>¿Cómo lo recibes?</legend>
      <label><input type="radio" name="delivery" value="domicilio"<?= $data['delivery'] !== 'retiro' ? ' checked' : '' ?>><span><b>A domicilio</b><small><?= $home->shipping ? money($home->shipping) . ' · gratis desde ' . money(Market\Models\Totals::FREE_SHIPPING_FROM) : 'Envío gratis' ?> · total <?= money($home->total) ?></small></span></label>
      <label><input type="radio" name="delivery" value="retiro"<?= $data['delivery'] === 'retiro' ? ' checked' : '' ?>><span><b>Lo retiro yo</b><small>Sin costo de envío · total <?= money($pickup->total) ?></small></span></label>
    </fieldset>
    <?= $this->partial('partials/field', ['name' => 'address', 'label' => 'Dirección (solo para domicilio)', 'attributes' => ' maxlength="200" autocomplete="street-address"', 'data' => $data, 'errors' => $errors]) ?>
    <?= $this->partial('partials/field', ['name' => 'mobile_number', 'label' => 'Teléfono', 'type' => 'tel', 'attributes' => ' required maxlength="20" autocomplete="tel"', 'data' => $data, 'errors' => $errors, 'help' => 'Cada emprendimiento te escribirá aquí para coordinar.']) ?>
    <details class="retiros">
      <summary><?= icon('ubicacion') ?>Dónde se retira</summary>
      <ul><?php foreach ($cart->sellers() as $store): ?><li><b><?= e($store['name']) ?></b> (<?= e($store['neighborhood']) ?>): <?= e($store['pickup']) ?></li><?php endforeach ?></ul>
    </details>
    <p class="nota"><?= icon('info') ?>Es una demostración: no se pide tarjeta ni se cobra nada. Pagas a cada emprendimiento al recibir.</p>
    <button class="boton lleno"<?= $cart->shortage() ? ' disabled' : '' ?>>Confirmar pedido</button>
  </form>
  <section class="tarjeta">
    <h2>Resumen</h2>
    <ul class="resumen"><?php foreach ($cart->items() as $item): ?><li><span><?= $item['quantity'] ?> × <?= e($item['name']) ?><small><?= e($item['seller_name']) ?></small></span><b><?= money($item['price'] * $item['quantity']) ?></b></li><?php endforeach ?></ul>
    <?= $this->partial('partials/totals', ['totals' => $home]) ?>
    <p><small>El total de arriba es con domicilio. Si retiras, no pagas envío.</small></p>
    <a href="/carrito">Cambiar el carrito</a>
  </section>
</div>
