<?php use function Market\e; ?>
<form action="/registro" method="post" class="tarjeta formulario media">
  <h1>Crear cuenta</h1>
  <p class="suave">Es una demostración: usa datos inventados.</p>
  <?= $csrf ?><input type="hidden" name="volver" value="<?= e($back) ?>">
  <?= $this->partial('partials/profile', compact('data', 'errors')) ?>
  <?= $this->partial('partials/field', ['name' => 'password', 'label' => 'Contraseña', 'type' => 'password', 'attributes' => ' required minlength="10" maxlength="72" autocomplete="new-password"', 'help' => '10 letras o más. Una frase corta funciona bien.', 'data' => [], 'errors' => $errors]) ?>
  <button class="boton lleno">Crear cuenta</button>
  <p>¿Ya tienes cuenta? <a href="/entrar?volver=<?= e(rawurlencode($back)) ?>">Entra aquí</a></p>
</form>
