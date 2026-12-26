<?php

declare(strict_types=1);

// Con el servidor de PHP, las imágenes y estilos se entregan directo
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)) && !str_ends_with(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '.php')) {
    return false;
}

require __DIR__ . '/../src/bootstrap.php';

try {
    $app = new Market\App(Market\Database::connect(), new Market\PhpSession());
} catch (PDOException $error) {
    error_log($error->getMessage());
    http_response_code(503);
    exit('No hay conexión con la base de datos. Revisa el archivo .env y que PostgreSQL esté encendido.');
}
$app->handle(Market\Request::fromGlobals())->send();
