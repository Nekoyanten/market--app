<?php

declare(strict_types=1);

// Prepara la base de datos: la crea si falta, aplica los archivos de database/ y crea la cuenta de administración.
// Con DEMO_PASSWORD, las cuentas de muestra (@feria.demo) pueden entrar y se crean pedidos de ejemplo.
// Se puede repetir: solo hace lo que falte.

use Market\Database;
use Market\Models\{Orders, Users};

require __DIR__ . '/../src/bootstrap.php';

$name = getenv('DB_NAME') ?: 'marketapp';
try {
    $db = Database::connect();
} catch (PDOException $error) {
    if (!str_contains($error->getMessage(), 'does not exist') && !str_contains($error->getMessage(), 'no existe')) {
        fwrite(STDERR, "No pude conectar. Revisa .env y que PostgreSQL esté encendido.\n{$error->getMessage()}\n");
        exit(1);
    }
    Database::connect('postgres')->script('CREATE DATABASE "' . str_replace('"', '""', $name) . '"');
    echo "Base de datos $name creada.\n";
    $db = Database::connect();
}

$db->script('CREATE SCHEMA IF NOT EXISTS market; CREATE TABLE IF NOT EXISTS market.migrations (name TEXT PRIMARY KEY)');
foreach (glob(__DIR__ . '/../database/*.sql') as $file) {
    $migration = basename($file);
    if (!$db->value('SELECT 1 FROM migrations WHERE name = ?', [$migration])) {
        $db->transaction(function () use ($db, $file, $migration): void {
            $db->script((string) file_get_contents($file));
            $db->run('INSERT INTO migrations (name) VALUES (?)', [$migration]);
        });
        echo "$migration aplicado.\n";
    }
}

[$email, $password] = [mb_strtolower((string) getenv('ADMIN_EMAIL')), (string) getenv('ADMIN_PASSWORD')];
if ($email !== '' && !$db->value('SELECT 1 FROM users WHERE lower(email) = ? AND deleted_at IS NULL', [$email])) {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($password) < 10 || strlen($password) > 72) {
        fwrite(STDERR, "ADMIN_EMAIL debe ser un correo y ADMIN_PASSWORD debe tener entre 10 y 72 letras.\n");
        exit(1);
    }
    (new Users($db))->create(['firstname' => 'Admin', 'lastname' => 'Market', 'email' => $email, 'mobile_number' => '0000000'], $password, 'admin');
    echo "Cuenta de administración creada: $email\n";
}
$demo = (string) getenv('DEMO_PASSWORD');
if ($demo !== '') {
    if (mb_strlen($demo) < 10 || strlen($demo) > 72) {
        fwrite(STDERR, "DEMO_PASSWORD debe tener entre 10 y 72 letras.\n");
        exit(1);
    }
    $db->run("UPDATE users SET password = ? WHERE email LIKE '%@feria.demo'", [password_hash($demo, PASSWORD_DEFAULT)]);
    echo "Cuentas de muestra listas: marta@feria.demo (vende), sofia@feria.demo (compra) y las demás de database/002_catalog.sql.\n";
    if (!$db->value('SELECT 1 FROM orders')) {
        demoOrders($db);
        echo "Pedidos de ejemplo creados.\n";
    }
}
echo "Listo.\n";

/** Unos pedidos de Sofía en distintos estados, para que los paneles no se vean vacíos. */
function demoOrders(Database $db): void
{
    $orders = new Orders($db);
    $sofia = (int) $db->value("SELECT id FROM users WHERE email = 'sofia@feria.demo'");
    $examples = [
        [['taza-lila' => 2, 'planta-selva' => 1], 'retiro', ['barro-vivo' => 'entregado', 'vivero-la-esquina' => 'entregado']],
        [['balon-cancha' => 1, 'termo-bruma' => 1], 'retiro', ['barrio-activo' => 'entregado']],
        [['audifonos-nube' => 1, 'serum-claro' => 1], 'domicilio', ['retec' => 'listo', 'botica-alba' => 'preparando']],
        [['bolso-oliva' => 1, 'lampara-duna' => 1], 'domicilio', ['cuero-y-puntada' => 'nuevo', 'barro-vivo' => 'nuevo']],
    ];
    foreach ($examples as [$items, $delivery, $statuses]) {
        foreach ($items as $slug => $quantity) {
            $db->run('INSERT INTO cart_items (user_id, product_id, quantity) SELECT ?, id, ? FROM products WHERE slug = ?', [$sofia, $quantity, $slug]);
        }
        $id = $orders->place($sofia, $delivery, 'Carrera 7 # 10-15, El Prado', '3009990011', null);
        foreach ($statuses as $slug => $status) {
            $seller = (int) $db->value('SELECT id FROM sellers WHERE slug = ?', [$slug]);
            // Se recorre el camino completo, igual que lo haría el emprendimiento desde su panel
            foreach (array_slice(['preparando', 'listo', 'entregado'], 0, array_search($status, ['nuevo', 'preparando', 'listo', 'entregado'], true)) as $step) {
                $orders->advance($id, $seller, $step);
            }
        }
    }
}
