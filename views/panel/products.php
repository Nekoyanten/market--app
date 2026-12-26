<?php use function Market\{e, icon, money}; ?>
<div class="cabeza"><h1>Mis productos</h1><a class="boton" href="/panel/productos/nuevo"><?= icon('mas') ?>Publicar producto</a></div>
<?php if (!$products): ?>
  <section class="tarjeta vacio"><?= icon('imagen') ?><h2>Todavía no publicas nada</h2><p>Sube tu primer producto con una buena foto: es lo primero que miran tus vecinos.</p><a class="boton" href="/panel/productos/nuevo">Publicar el primero</a></section>
<?php else: ?>
  <div class="tarjeta tabla">
    <table>
      <thead><tr><th>Producto</th><th>Precio</th><th>Unidades</th><th>Estado</th><th><span class="oculto">Editar</span></th></tr></thead>
      <tbody>
        <?php foreach ($products as $product): ?>
          <tr>
            <td><div class="persona"><img src="<?= e($product['image']) ?>" alt="" width="40" height="44" loading="lazy"><span><b><?= e($product['name']) ?></b><small><?= e($product['category_name']) ?> · <?= e($product['variant']) ?></small></span></div></td>
            <td><?= money($product['price']) ?><?php if ($product['previous_price']): ?><small><del><?= money($product['previous_price']) ?></del></small><?php endif ?></td>
            <td class="<?= $product['stock'] ? '' : 'mal' ?>"><?= $product['stock'] ?: 'Agotado' ?></td>
            <td><span class="estado<?= $product['active'] ? ' activo' : '' ?>"><?= $product['active'] ? 'A la venta' : 'Oculto' ?></span></td>
            <td><a class="redondo" href="/panel/productos/<?= $product['id'] ?>" aria-label="Editar <?= e($product['name']) ?>"><?= icon('editar') ?></a></td>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  </div>
<?php endif ?>
