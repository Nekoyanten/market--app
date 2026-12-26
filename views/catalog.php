<?php use function Market\{e, icon}; ?>
<div class="cabeza"><h1><?= e($heading) ?></h1><p><?= count($products) ?> <?= count($products) === 1 ? 'producto' : 'productos' ?></p></div>
<div class="filtros">
  <nav aria-label="Categorías">
    <a href="/catalogo"<?= $filters['categoria'] === '' && $filters['ofertas'] === '' && $filters['q'] === '' ? ' aria-current="page"' : '' ?>>Todo</a>
    <?php foreach ($categories as $category): ?><a href="/catalogo?categoria=<?= e($category['slug']) ?>"<?= $filters['categoria'] === $category['slug'] ? ' aria-current="page"' : '' ?>><?= e($category['name']) ?></a><?php endforeach ?>
  </nav>
  <form action="/catalogo" data-orden>
    <?php foreach (['q', 'categoria', 'ofertas'] as $key): if ($filters[$key] !== ''): ?><input type="hidden" name="<?= $key ?>" value="<?= e($filters[$key]) ?>"><?php endif; endforeach ?>
    <select name="orden" aria-label="Ordenar por">
      <?php foreach (['recientes' => 'Más recientes', 'precio-menor' => 'Menor precio', 'precio-mayor' => 'Mayor precio', 'nombre' => 'Nombre'] as $value => $label): ?><option value="<?= $value ?>"<?= $filters['orden'] === $value ? ' selected' : '' ?>><?= $label ?></option><?php endforeach ?>
    </select><button>Ordenar</button>
  </form>
</div>
<?php if ($products): ?><?= $this->partial('partials/grid', ['products' => $products]) ?><?php else: ?>
  <p class="tarjeta vacio"><?= icon('buscar') ?>No encontramos productos. Prueba con otra palabra.</p>
<?php endif ?>
