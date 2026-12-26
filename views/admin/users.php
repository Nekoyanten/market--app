<?php use function Market\{e, icon}; ?>
<div class="cabeza"><h1>Usuarios</h1><form class="buscar chico" action="/admin/usuarios"><input type="search" name="q" value="<?= e($text) ?>" placeholder="Nombre o correo" aria-label="Buscar usuarios"><button aria-label="Buscar"><?= icon('buscar') ?></button></form></div>
<div class="tarjeta tabla">
  <table>
    <thead><tr><th>Persona</th><th>Teléfono</th><th>Identificación</th><th>Estado</th><th><span class="oculto">Acciones</span></th></tr></thead>
    <tbody>
      <?php foreach ($users as $person): ?>
        <tr>
          <td><div class="persona"><img src="<?= e($person['url_photo']) ?>" alt="" width="40" height="40"><span><b><?= e("{$person['firstname']} {$person['lastname']}") ?></b><small><?= e($person['email']) ?></small></span></div></td>
          <td><?= e($person['mobile_number']) ?></td><td><?= e($person['ide_number'] ?? '–') ?></td>
          <td><span class="estado<?= $person['status'] ? ' activo' : '' ?>"><?= $person['status'] ? ($person['role'] === 'admin' ? 'Administra' : 'Activa') : 'Inactiva' ?></span></td>
          <td><a class="redondo" href="/admin/usuarios/<?= $person['id'] ?>" aria-label="Editar a <?= e($person['firstname']) ?>"><?= icon('editar') ?></a></td>
        </tr>
      <?php endforeach ?>
    </tbody>
  </table>
  <?php if (!$users): ?><p class="vacio">Nadie coincide con esa búsqueda.</p><?php endif ?>
</div>
