<?php
$field = fn (string $name, string $label, string $attributes, string $type = 'text', string $help = '') => $this->partial('partials/field', compact('name', 'label', 'attributes', 'type', 'help') + ['data' => $data, 'errors' => $errors]);
?>
<div class="par">
  <?= $field('firstname', 'Nombre', ' required maxlength="60" autocomplete="given-name"') ?>
  <?= $field('lastname', 'Apellido', ' required maxlength="60" autocomplete="family-name"') ?>
</div>
<div class="par">
  <?= $field('email', 'Correo', ' required maxlength="200" autocomplete="email"', 'email') ?>
  <?= $field('mobile_number', 'Teléfono', ' required maxlength="20" autocomplete="tel"', 'tel') ?>
</div>
<?php if (!empty($complete)): ?>
  <div class="par">
    <?= $field('address', 'Dirección (opcional)', ' maxlength="200" autocomplete="street-address"') ?>
    <?= $field('ide_number', 'Identificación (opcional)', ' maxlength="15"') ?>
  </div>
<?php endif ?>
