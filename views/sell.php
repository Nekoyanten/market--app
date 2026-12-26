<?php

use Market\Models\Sellers;

use function Market\{e, icon};

$field = fn (string $name, string $label, string $attributes, string $help = '', string $type = 'text') => $this->partial('partials/field', compact('name', 'label', 'attributes', 'help', 'type') + ['data' => $data, 'errors' => $errors]);
?>
<section class="portada vender">
  <div>
    <h1>Vende lo que haces a tus vecinos</h1>
    <p>Abre tu emprendimiento en la feria, sube fotos de tus productos y recibe pedidos. Tú decides si entregas a domicilio o si te los retiran.</p>
  </div>
</section>

<ol class="tarjeta pasos numerados">
  <li><b>Cuéntanos qué haces</b><span>Llena el formulario con tu barrio y dónde te pueden retirar.</span></li>
  <li><b>Lo revisamos</b><span>La administración confirma que es un emprendimiento real del barrio.</span></li>
  <li><b>Publica y vende</b><span>Sube tus productos con fotos y atiende los pedidos desde tu panel.</span></li>
</ol>

<?php if (!$user): ?>
  <section class="tarjeta angosta vacio">
    <?= icon('cuenta') ?>
    <h2>Primero necesitas una cuenta</h2>
    <p>Con la misma cuenta compras y vendes.</p>
    <div class="acciones">
      <a class="boton" href="/registro?volver=%2Fvender">Crear cuenta</a>
      <a class="boton borde-oscuro" href="/entrar?volver=%2Fvender">Ya tengo cuenta</a>
    </div>
  </section>
<?php elseif ($seller): ?>
  <section class="tarjeta angosta estado-solicitud">
    <span class="estado <?= e($seller['status']) ?>"><?= e(Sellers::STATUS[$seller['status']]) ?></span>
    <h2><?= e($seller['name']) ?></h2>
    <?php if ($seller['status'] === 'pending'): ?>
      <p>Recibimos tu solicitud el <?= (new DateTimeImmutable($seller['created_at']))->format('d/m/Y') ?>. Cuando la administración la apruebe, aquí aparecerá tu panel.</p>
    <?php elseif ($seller['status'] === 'paused'): ?>
      <p>Tu emprendimiento está pausado: tus productos no se muestran mientras tanto.</p>
    <?php else: ?>
      <p>Tu solicitud no fue aprobada.</p>
    <?php endif ?>
    <?php if ($seller['review_note']): ?><p class="nota"><?= icon('info') ?><span><b>Mensaje de la administración:</b> <?= e($seller['review_note']) ?></span></p><?php endif ?>
  </section>
<?php else: ?>
  <form action="/vender" method="post" class="tarjeta formulario media">
    <?= $csrf ?>
    <h2>Tu emprendimiento</h2>
    <?php if (isset($errors['general'])): ?><p class="mal" role="alert"><?= e($errors['general']) ?></p><?php endif ?>
    <div class="par">
      <?= $field('name', 'Nombre', ' required maxlength="60"', 'Así lo verán tus clientes.') ?>
      <?= $field('neighborhood', 'Barrio', ' required maxlength="60"') ?>
    </div>
    <label class="campo">Qué haces y por qué
      <textarea name="story" rows="4" maxlength="600" required<?= isset($errors['story']) ? ' aria-invalid="true" aria-describedby="error-story"' : '' ?>><?= e($data['story'] ?? '') ?></textarea>
      <?php if (isset($errors['story'])): ?><small class="mal" id="error-story"><?= e($errors['story']) ?></small><?php else: ?><small>Hasta 600 letras. Las historias cercanas venden más.</small><?php endif ?>
    </label>
    <div class="par">
      <?= $field('phone', 'Teléfono o WhatsApp', ' required maxlength="20" autocomplete="tel"', 'Tus clientes te escribirán aquí.', 'tel') ?>
      <?= $field('pickup', 'Dónde y cuándo retirar', ' required maxlength="200"', 'Por ejemplo: Calle 12 # 4-20, de lunes a sábado de 9 a 6.') ?>
    </div>
    <label class="casilla"><input type="checkbox" name="accept" value="1" required<?= isset($errors['accept']) ? ' aria-invalid="true"' : '' ?>>Vendo productos hechos o reparados por mí y cumplo con los pedidos que acepto.</label>
    <?php if (isset($errors['accept'])): ?><small class="mal"><?= e($errors['accept']) ?></small><?php endif ?>
    <button class="boton"><?= icon('tienda') ?>Enviar solicitud</button>
  </form>
<?php endif ?>
