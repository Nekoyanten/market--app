<?php use function Market\{e, icon}; $self = $person['id'] === $user['id']; ?>
<div class="cabeza"><h1><?= e("{$person['firstname']} {$person['lastname']}") ?></h1><a href="/admin/usuarios">Volver</a></div>
<form action="/admin/usuarios/<?= $person['id'] ?>" method="post" class="tarjeta formulario media">
  <?= $csrf ?>
  <?php if (isset($errors['general'])): ?><p class="mal" role="alert"><?= e($errors['general']) ?></p><?php endif ?>
  <?= $this->partial('partials/profile', ['data' => $person, 'errors' => $errors, 'complete' => true]) ?>
  <label class="casilla"><input type="checkbox" name="status" value="1"<?= $person['status'] ? ' checked' : '' ?>> Puede entrar a su cuenta</label>
  <button class="boton">Guardar</button>
</form>
<?php if (!$self): ?>
  <form action="/admin/usuarios/<?= $person['id'] ?>/borrar" method="post" class="tarjeta formulario media" data-confirmar="¿Borrar esta cuenta? No se puede deshacer.">
    <h2>Borrar cuenta</h2><p class="suave">Se borran sus datos personales. Sus pedidos quedan sin nombre.</p>
    <?= $csrf ?><button class="boton peligro"><?= icon('borrar') ?>Borrar cuenta</button>
  </form>
<?php endif ?>
