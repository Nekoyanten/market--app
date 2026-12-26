<?php

declare(strict_types=1);

use Market\{App, Database, Request, Response, Session};
use PHPUnit\Framework\TestCase;

/** Visita la tienda como lo haría un navegador, sin encender un servidor. */
abstract class ShopTestCase extends TestCase
{
    protected const PASSWORD = 'una frase de prueba';
    protected static Database $db;
    protected Session $session;

    public static function setUpBeforeClass(): void
    {
        self::$db = Database::connect();
    }

    protected function setUp(): void
    {
        // Cada prueba empieza con la feria de muestra recién cargada
        self::$db->run('TRUNCATE users, login_attempts, categories, coupons RESTART IDENTITY CASCADE');
        self::$db->script((string) file_get_contents(__DIR__ . '/../database/002_catalog.sql'));
        self::$db->run('UPDATE products SET stock = 10');
        $this->session = new Session();
    }

    protected function get(string $path, array $query = []): Response
    {
        return (new App(self::$db, $this->session))->handle(new Request('GET', $path, $query));
    }

    protected function post(string $path, array $data = [], array $files = [], bool $csrf = true): Response
    {
        return (new App(self::$db, $this->session))->handle(new Request('POST', $path, post: $data + ($csrf ? ['csrf' => $this->session->token()] : []), files: $files));
    }

    protected function person(string $email = 'ana@example.com', string $role = 'customer', string $firstname = 'Ana'): array
    {
        $data = ['firstname' => $firstname, 'lastname' => 'Prueba', 'email' => $email, 'mobile_number' => '3000000000'];

        return (new Market\Models\Users(self::$db))->create($data, self::PASSWORD, $role);
    }

    protected function login(string $email = 'ana@example.com', string $password = self::PASSWORD): Response
    {
        return $this->post('/entrar', ['email' => $email, 'password' => $password]);
    }

    /** Entra con una cuenta de muestra que vende, por ejemplo Marta de Barro Vivo. */
    protected function loginSeller(string $email = 'marta@feria.demo'): array
    {
        $user = self::$db->one('SELECT * FROM users WHERE email = ?', [$email]);
        (new Market\Models\Users(self::$db))->setPassword($user['id'], self::PASSWORD);
        $this->session = new Session();
        $this->login($email);

        return self::$db->one('SELECT * FROM sellers WHERE user_id = ?', [$user['id']]);
    }

    /** Un archivo subido como lo entrega PHP en $_FILES. */
    protected function upload(int $width = 900, int $height = 700, string $extra = ''): array
    {
        $path = tempnam(sys_get_temp_dir(), 'img');
        imagepng(imagecreatetruecolor($width, $height), $path);
        file_put_contents($path, $extra, FILE_APPEND);

        return ['name' => 'foto.png', 'type' => 'image/png', 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => filesize($path)];
    }

    protected function product(string $slug): array
    {
        return self::$db->one('SELECT * FROM products WHERE slug = ?', [$slug]);
    }

    protected function assertRedirect(string $path, Response $response): void
    {
        self::assertSame([303, $path], [$response->status, $response->headers['Location'] ?? null]);
    }
}
