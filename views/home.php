<?php use function Market\{e, icon, money}; ?>
<section class="portada">
  <div>
    <h1>Lo que se hace en el barrio, a un clic</h1>
    <p>Compra directo a emprendimientos de tus vecinos: cerámica, plantas, cosmética natural, tecnología reparada y más.</p>
    <div class="acciones">
      <a class="boton claro" href="/catalogo">Ver productos<?= icon('flecha') ?></a>
      <a class="boton borde" href="/vender">Quiero vender</a>
    </div>
  </div>
  <img src="/img/portada.webp" alt="Bolso, audífonos, reloj, gafas, taza y perfume de emprendimientos del barrio" width="1000" height="880" fetchpriority="high">
</section>

<ul class="impacto" aria-label="La feria en números">
  <li><b><?= $impact['sellers'] ?></b><span>emprendimientos</span></li>
  <li><b><?= $impact['neighborhoods'] ?></b><span><?= (int) $impact['neighborhoods'] === 1 ? 'barrio' : 'barrios' ?></span></li>
  <li><b><?= $impact['products'] ?></b><span>productos</span></li>
  <li><b><?= money((int) $impact['sold']) ?></b><span>que se quedaron en el barrio</span></li>
</ul>

<nav class="tarjeta categorias" aria-label="Categorías">
  <?php foreach ($categories as $category): ?><a href="/catalogo?categoria=<?= e($category['slug']) ?>"><span class="<?= e($category['slug']) ?>"><?= icon($category['slug']) ?></span><?= e($category['name']) ?></a><?php endforeach ?>
</nav>

<?php if ($sellers): ?>
  <div class="cabeza"><h2>Conoce a quienes lo hacen</h2><a href="/emprendedores">Ver todos</a></div>
  <?= $this->partial('partials/sellers', ['sellers' => $sellers]) ?>
<?php endif ?>

<?php if ($deals): ?>
  <div class="cabeza"><h2>Ofertas de la semana</h2><a href="/catalogo?ofertas=1">Ver todas</a></div>
  <?= $this->partial('partials/grid', ['products' => $deals]) ?>
<?php endif ?>
<?php if ($new): ?>
  <div class="cabeza"><h2>Recién llegados</h2><a href="/catalogo">Ver todos</a></div>
  <?= $this->partial('partials/grid', ['products' => $new]) ?>
<?php endif ?>

<section class="tarjeta pasos">
  <h2>Cómo funciona</h2>
  <ol>
    <li><?= icon('buscar') ?><b>Eliges</b><span>Productos de varios emprendimientos en un solo carrito.</span></li>
    <li><?= icon('caja') ?><b>Cada uno prepara lo suyo</b><span>El pedido se divide y cada emprendimiento ve solo su parte.</span></li>
    <li><?= icon('ubicacion') ?><b>Lo recibes o lo retiras</b><span>A domicilio o en el taller de quien lo hizo, sin costo de envío.</span></li>
  </ol>
</section>

<a class="invitacion" href="/vender">
  <span><b>¿Haces algo con tus manos?</b>Abre tu emprendimiento en la feria: sube fotos, pon precios y recibe pedidos de tus vecinos.</span>
  <span class="boton"><?= icon('tienda') ?>Vende aquí</span>
</a>
