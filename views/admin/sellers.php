<?php

use Market\Models\Sellers;

use function Market\{e, icon};
?>
<div class="cabeza"><h1>Emprendimientos</h1><p><?= count($sellers) ?> en esta lista</p></div>
<div class="filtros">
  <nav aria-label="Estado">
    <a href="/admin/emprendedores"<?= $status === '' ? ' aria-current="page"' : '' ?>>Todos</a>
    <?php foreach (Sellers::STATUS as $value => $label): ?><a href="/admin/emprendedores?estado=<?= $value ?>"<?= $status === $value ? ' aria-current="page"' : '' ?>><?= e($label) ?></a><?php endforeach ?>
  </nav>
</div>
<?php if (!$sellers): ?><p class="tarjeta vacio"><?= icon('listo') ?>No hay emprendimientos en este estado.</p><?php endif ?>
<?php foreach ($sellers as $store): ?>
  <article class="tarjeta revision">
    <header>
      <h2><?= e($store['name']) ?></h2>
      <span class="estado <?= e($store['status']) ?>"><?= e(Sellers::STATUS[$store['status']]) ?></span>
    </header>
    <p class="suave"><?= icon('ubicacion') ?><?= e($store['neighborhood']) ?> · <?= e("{$store['firstname']} {$store['lastname']}") ?> · <?= e($store['email']) ?> · <?= e($store['phone']) ?></p>
    <p><?= nl2br(e($store['story'])) ?></p>
    <p><small>Retiro: <?= e($store['pickup']) ?> · <?= $store['products'] ?> productos · Solicitud del <?= (new DateTimeImmutable($store['created_at']))->format('d/m/Y') ?></small></p>
    <form action="/admin/emprendedores/<?= $store['id'] ?>" method="post" class="decidir">
      <?= $csrf ?>
      <label class="campo">Mensaje para el emprendimiento (opcional)<input name="note" maxlength="300" value="<?= e($store['review_note'] ?? '') ?>"></label>
      <div class="acciones">
        <?php if ($store['status'] !== 'approved'): ?><button class="boton chico" name="status" value="approved">Aprobar</button><?php endif ?>
        <?php if ($store['status'] === 'approved'): ?><button class="boton chico borde-oscuro" name="status" value="paused">Pausar</button><?php endif ?>
        <?php if ($store['status'] === 'pending'): ?><button class="boton chico peligro" name="status" value="rejected">Rechazar</button><?php endif ?>
      </div>
    </form>
  </article>
<?php endforeach ?>
