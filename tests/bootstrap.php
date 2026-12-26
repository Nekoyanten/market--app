<?php

declare(strict_types=1);

// Las pruebas usan otra base de datos: nunca tocan la de la tienda.
require __DIR__ . '/../src/bootstrap.php';
putenv('DB_NAME=marketapp_test');
putenv('ADMIN_EMAIL=');
putenv('DEMO_PASSWORD=');
$admin = Market\Database::connect('postgres');
$admin->script('DROP DATABASE IF EXISTS marketapp_test');
passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/../bin/setup.php'), $code);
if ($code !== 0) {
    exit($code);
}
require __DIR__ . '/ShopTestCase.php';
