<?php

use function Market\e;

// Un campo de formulario con su mensaje de error
$type ??= 'text';
$error = $errors[$name] ?? null;
?>
<label class="campo"><?= e($label) ?>
  <input type="<?= e($type) ?>" name="<?= e($name) ?>"<?= $type === 'password' ? '' : ' value="' . e($data[$name] ?? '') . '"' ?><?= $attributes ?? '' ?><?= $error ? ' aria-invalid="true" aria-describedby="error-' . e($name) . '"' : '' ?>>
  <?php if ($error): ?><small class="mal" id="error-<?= e($name) ?>"><?= e($error) ?></small><?php elseif (!empty($help)): ?><small><?= e($help) ?></small><?php endif ?>
</label>
