<?php use function Market\e; ?>
<form action="/entrar" method="post" class="tarjeta formulario angosta">
  <h1>Entrar</h1>
  <?= $csrf ?><input type="hidden" name="volver" value="<?= e($back) ?>">
  <?php if ($error): ?><p class="mal" role="alert"><?= e($error) ?></p><?php endif ?>
  <?= $this->partial('partials/field', ['name' => 'email', 'label' => 'Correo', 'type' => 'email', 'attributes' => ' required autocomplete="username"', 'data' => ['email' => $email], 'errors' => []]) ?>
  <?= $this->partial('partials/field', ['name' => 'password', 'label' => 'Contraseña', 'type' => 'password', 'attributes' => ' required autocomplete="current-password"', 'data' => [], 'errors' => []]) ?>
  <button class="boton lleno">Entrar</button>
  <p>¿Primera vez? <a href="/registro?volver=<?= e(rawurlencode($back)) ?>">Crea tu cuenta</a></p>
</form>
