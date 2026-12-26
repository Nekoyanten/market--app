<?php

declare(strict_types=1);

use Market\Models\Users;

final class SecurityTest extends ShopTestCase
{
    public function testSqlInjectionDoesNotLogIn(): void
    {
        $this->person();
        foreach (["ana@example.com' --", "' OR '1'='1", "x'; DROP TABLE market.users; --"] as $attack) {
            self::assertSame(422, $this->login($attack)->status);
            self::assertSame(422, $this->login('ana@example.com', $attack)->status);
        }
        self::assertSame(1, self::$db->value("SELECT count(*) FROM users WHERE email NOT LIKE '%@feria.demo'"));
    }

    public function testSqlInjectionInSearchFindsNothing(): void
    {
        self::assertStringContainsString('0 productos', $this->get('/catalogo', ['q' => "' OR 1=1 --"])->body);
        self::assertSame(200, $this->get('/catalogo', ['orden' => 'price; DROP TABLE products'])->status);
    }

    public function testPasswordIsStoredHashed(): void
    {
        $stored = $this->person()['password'];
        self::assertStringNotContainsString(self::PASSWORD, $stored);
        self::assertTrue(password_verify(self::PASSWORD, $stored));
    }

    public function testEveryAdminRouteRejectsGuestsAndCustomers(): void
    {
        $id = $this->person()['id'];
        $visit = fn (string $method, string $path) => $method === 'GET' ? $this->get(str_replace('{id}', "$id", $path)) : $this->post(str_replace('{id}', "$id", $path));
        $routes = array_filter(require __DIR__ . '/../src/routes.php', fn ($route) => str_starts_with($route[1], '/admin'));
        self::assertNotEmpty($routes);
        foreach ($routes as [$method, $path]) {
            self::assertStringStartsWith('/entrar', $visit($method, $path)->headers['Location'] ?? '', "$method $path sin sesión");
        }
        $this->login();
        foreach ($routes as [$method, $path]) {
            self::assertSame(403, $visit($method, $path)->status, "$method $path con cuenta de cliente");
        }
        self::assertNull(self::$db->value('SELECT deleted_at FROM users WHERE id = ?', [$id]));
    }

    public function testEveryPostRouteNeedsTheFormToken(): void
    {
        foreach (require __DIR__ . '/../src/routes.php' as [$method, $path]) {
            if ($method === 'POST') {
                self::assertSame(403, $this->post(str_replace('{id}', '1', $path), csrf: false)->status, $path);
            }
        }
    }

    public function testNamesAreEscaped(): void
    {
        $this->person(firstname: '<script>alert(1)</script>');
        $this->person('admin@example.com', 'admin');
        $this->login('admin@example.com');
        $body = $this->get('/admin/usuarios')->body;
        self::assertStringNotContainsString('<script>alert', $body);
        self::assertStringContainsString('&lt;script&gt;alert', $body);
    }

    public function testBlocksAfterFiveWrongPasswords(): void
    {
        $this->person();
        for ($i = 0; $i < 5; $i++) {
            $this->login(password: 'otra clave');
        }
        $response = $this->login();
        self::assertSame(422, $response->status);
        self::assertStringContainsString('Espera 15 minutos', $response->body);
    }

    public function testChangingPasswordClosesOtherSessions(): void
    {
        $this->person();
        $this->login();
        $other = $this->session;
        $this->session = new Market\Session();
        $this->login();
        $this->assertRedirect('/cuenta', $this->post('/cuenta/clave', ['old_password' => self::PASSWORD, 'new_password' => 'otra frase distinta']));
        self::assertSame(200, $this->get('/cuenta')->status);
        $this->session = $other;
        self::assertSame(303, $this->get('/cuenta')->status);
    }

    public function testDoesNotRedirectToOtherSites(): void
    {
        $this->person();
        foreach (['https://malo.example', '//malo.example', '/\\malo.example'] as $target) {
            $this->session = new Market\Session();
            $this->assertRedirect('/', $this->post('/entrar', ['email' => 'ana@example.com', 'password' => self::PASSWORD, 'volver' => $target]));
        }
    }

    public function testOnlyRealImagesAreAccepted(): void
    {
        $user = $this->person();
        $users = new Users(self::$db);
        $file = tempnam(sys_get_temp_dir(), 'foto');
        file_put_contents($file, 'GIF89a<?php echo "hola"; ?>');
        try {
            $users->setPhoto($user['id'], $file);
            self::fail('Aceptó un archivo que no es una imagen');
        } catch (Market\Rejected) {
            self::assertSame(0, self::$db->value('SELECT count(*) FROM user_photos'));
        }
        imagepng(imagecreatetruecolor(400, 300), $file);
        file_put_contents($file, '<?php echo "hola"; ?>', FILE_APPEND);
        $users->setPhoto($user['id'], $file);
        unlink($file);

        $path = $users->find($user['id'])['url_photo'];
        $this->login();
        $photo = $this->get($path);
        self::assertSame('image/jpeg', $photo->headers['Content-Type']);
        self::assertStringNotContainsString('<?php', $photo->body);

        $this->person('otra@example.com');
        $this->session = new Market\Session();
        $this->login('otra@example.com');
        self::assertSame(404, $this->get($path)->status);
    }

    public function testSecurityHeaders(): void
    {
        $headers = $this->get('/')->headers;
        self::assertStringContainsString("default-src 'self'", $headers['Content-Security-Policy']);
        self::assertSame('nosniff', $headers['X-Content-Type-Options']);
    }
}
