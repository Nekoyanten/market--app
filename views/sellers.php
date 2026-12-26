<?php use function Market\{e, icon}; ?>
<div class="cabeza"><h1>Emprendimientos<?= $barrio !== '' ? ' de ' . e($barrio) : '' ?></h1><p><?= count($sellers) ?> en la feria</p></div>
<div class="filtros">
  <nav aria-label="Barrios">
    <a href="/emprendedores"<?= $barrio === '' ? ' aria-current="page"' : '' ?>>Todos los barrios</a>
    <?php foreach ($neighborhoods as $name): ?><a href="/emprendedores?barrio=<?= e(rawurlencode($name)) ?>"<?= $barrio === $name ? ' aria-current="page"' : '' ?>><?= e($name) ?></a><?php endforeach ?>
  </nav>
</div>
<?php if ($sellers): ?>
  <?= $this->partial('partials/sellers', ['sellers' => $sellers]) ?>
<?php else: ?>
  <p class="tarjeta vacio"><?= icon('tienda') ?>Todavía no hay emprendimientos aquí.</p>
<?php endif ?>
<a class="invitacion" href="/vender"><span><b>¿Falta el tuyo?</b>Cuéntanos qué haces y súmate a la feria.</span><span class="boton"><?= icon('tienda') ?>Vende aquí</span></a>
