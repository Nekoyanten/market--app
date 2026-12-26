<?php

use function Market\{asset, e, icon};

$links = [
    ['/', 'inicio', 'Inicio'], ['/catalogo', 'catalogo', 'Catálogo'], ['/emprendedores', 'tienda', 'Emprendimientos'], ['/catalogo?ofertas=1', 'ofertas', 'Ofertas'], null,
    ['/pedidos', 'pedidos', 'Mis pedidos'], ['/favoritos', 'favorito', 'Favoritos'], ['/cuenta', 'cuenta', 'Mi cuenta'],
];
if (($seller['status'] ?? '') === 'approved') {
    array_push($links, null, ['/panel', 'panel', 'Mi emprendimiento'], ['/panel/productos', 'imagen', 'Mis productos'], ['/panel/pedidos', 'caja', 'Pedidos recibidos']);
}
if (($user['role'] ?? '') === 'admin') {
    array_push($links, null, ['/admin/emprendedores', 'corazon-mano', 'Revisar emprendimientos'], ['/admin/usuarios', 'usuarios', 'Usuarios'], ['/admin/productos', 'catalogo', 'Todos los productos']);
}
$here = $path . (!empty($filters['ofertas']) ? '?ofertas=1' : '');
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title === 'Mercado Vecino' ? $title : "$title | Mercado Vecino") ?></title>
  <meta name="description" content="Feria en línea para emprendimientos del barrio: cada vecino publica sus productos con fotos y recibe pedidos. Hecha con PHP y PostgreSQL.">
  <meta name="theme-color" content="#6550d0">
  <link rel="icon" href="/img/icono.svg" type="image/svg+xml">
  <link rel="preload" href="/fuentes/hanken-grotesk.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= e(asset('/estilos.css')) ?>">
  <script src="<?= e(asset('/tema.js')) ?>"></script>
  <script src="<?= e(asset('/app.js')) ?>" defer></script>
</head>
<body<?= $side ? ' class="con-carrito"' : '' ?>>
  <a class="saltar" href="#contenido">Ir al contenido</a>
  <aside id="menu" class="menu" popover>
    <a class="marca" href="/"><img src="/img/icono.svg" alt="" width="32" height="32">Mercado Vecino</a>
    <nav aria-label="Principal">
      <?php foreach ($links as $link): ?>
        <?php if ($link === null): ?><hr><?php continue; endif; [$href, $symbol, $label] = $link; ?>
        <a href="<?= e($href) ?>"<?= $here === $href ? ' aria-current="page"' : '' ?>><?= icon($symbol) ?><?= e($label) ?></a>
      <?php endforeach ?>
    </nav>
    <?php if (!$seller): ?>
      <a class="promo" href="/vender">
        <b>¿Tienes un emprendimiento?</b><span>Publica tus productos con fotos y vende a tus vecinos.</span>
        <img src="/img/compras.webp" alt="" width="560" height="480" loading="lazy">
      </a>
    <?php else: ?>
      <a class="promo" href="/catalogo">
        <b>10 % en una compra</b><span>Usa el cupón <strong>BIENVENIDA10</strong></span>
        <img src="/img/compras.webp" alt="" width="560" height="480" loading="lazy">
      </a>
    <?php endif ?>
    <a class="secundario" href="/proyecto"<?= $path === '/proyecto' ? ' aria-current="page"' : '' ?>><?= icon('codigo') ?>Cómo está hecho</a>
    <button type="button" class="secundario" id="tema" aria-pressed="false"><?= icon('luna') ?><span>Modo oscuro</span></button>
  </aside>

  <header class="barra">
    <button type="button" class="redondo abrir-menu" popovertarget="menu" aria-label="Menú"><?= icon('menu') ?></button>
    <form class="buscar" action="/catalogo" role="search">
      <input type="search" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="Buscar productos o emprendimientos" aria-label="Buscar productos o emprendimientos" maxlength="60">
      <button aria-label="Buscar"><?= icon('buscar') ?></button>
    </form>
    <a class="enlace ancho" href="/favoritos"><?= icon('favorito') ?>Favoritos</a>
    <a class="enlace" href="/carrito"><?= icon('carrito') ?><span class="oculto">Carrito</span><span class="globo" data-cantidad<?= $cart->count() ? '' : ' hidden' ?>><?= $cart->count() ?></span></a>
    <?php if ($user): ?>
      <a class="enlace persona" href="/cuenta"><img src="<?= e($user['url_photo']) ?>" alt="" width="36" height="36"><span class="ancho"><?= e($user['firstname']) ?></span></a>
      <form action="/salir" method="post"><?= $csrf ?><button class="redondo" aria-label="Cerrar sesión" title="Cerrar sesión"><?= icon('salir') ?></button></form>
    <?php else: ?>
      <a class="boton" href="/entrar">Entrar</a>
    <?php endif ?>
  </header>

  <main id="contenido"><?= $content ?></main>

  <?php if ($side): ?>
    <aside class="lateral" aria-label="Carrito y sugerencias">
      <section class="tarjeta" data-carrito><?= $this->partial('partials/cart') ?></section>
      <?php if ($side['suggestions']): ?>
        <section class="tarjeta">
          <h2>También te puede gustar</h2>
          <?php foreach ($side['suggestions'] as $product): ?>
            <div class="mini">
              <a href="/producto/<?= e($product['slug']) ?>"><img src="<?= e($product['image']) ?>" alt="" width="720" height="800" loading="lazy"><span><b><?= e($product['name']) ?></b><small><?= e($product['variant']) ?></small><strong><?= Market\money($product['price']) ?></strong></span></a>
              <form action="/carrito" method="post" data-parcial><?= $csrf ?><button class="agregar" name="product_id" value="<?= $product['id'] ?>" aria-label="Agregar <?= e($product['name']) ?> al carrito"><?= icon('mas') ?></button></form>
            </div>
          <?php endforeach ?>
        </section>
      <?php endif ?>
      <?php if ($side['seen']): ?>
        <section class="tarjeta">
          <h2>Vistos hace poco</h2>
          <div class="vistos"><?php foreach ($side['seen'] as $product): ?><a href="/producto/<?= e($product['slug']) ?>"><img src="<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>" width="720" height="800" loading="lazy"></a><?php endforeach ?></div>
        </section>
      <?php endif ?>
    </aside>
  <?php endif ?>

  <footer><p>Proyecto de demostración: los emprendimientos son inventados y los pedidos no se cobran. Usa datos de prueba.</p><p>De datos dispersos a algo con forma. <a href="https://nekoyanten.github.io/">Nicolas Yantén</a></p></footer>
  <p class="aviso-flotante" id="aviso" role="status"><?= e($notice) ?></p>
</body>
</html>
