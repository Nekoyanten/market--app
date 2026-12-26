<?php

declare(strict_types=1);

// Carga las clases por su nombre: Market\Models\Cart está en src/Models/Cart.php
spl_autoload_register(function (string $class): void {
    $file = __DIR__ . '/' . str_replace(['Market\\', '\\'], ['', '/'], $class) . '.php';
    if (str_starts_with($class, 'Market\\') && is_file($file)) {
        require $file;
    }
});
require __DIR__ . '/helpers.php';

// Lee .env sin reemplazar lo que ya definió el servidor
foreach (is_file(__DIR__ . '/../.env') ? file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES) : [] as $line) {
    if (preg_match('/^\s*([A-Z_]+)\s*=\s*(.*?)\s*$/', $line, $m) && getenv($m[1]) === false) {
        putenv("$m[1]=$m[2]");
    }
}
date_default_timezone_set('America/Bogota');
mb_internal_encoding('UTF-8');
ini_set('display_errors', PHP_SAPI === 'cli' ? '1' : '0'); // en la web los errores van al registro, no a la pantalla
ini_set('log_errors', '1');
