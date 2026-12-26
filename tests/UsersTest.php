<?php

declare(strict_types=1);

final class UsersTest extends ShopTestCase
{
    // Las personas creadas en la prueba, sin las cuentas de muestra
    private const PEOPLE = "SELECT email, deleted_at IS NOT NULL AS deleted FROM users WHERE email NOT LIKE '%@feria.demo'";
    private const FORM = ['firstname' => 'Luz', 'lastname' => 'Demo', 'email' => 'Luz@Example.com', 'mobile_number' => '300 000 0001'];

    public function testRegistersWithoutAddress(): void
    {
        $this->assertRedirect('/', $this->post('/registro', self::FORM + ['password' => self::PASSWORD]));
        $user = self::$db->one("SELECT * FROM users WHERE email = 'luz@example.com'");
        self::assertSame(['luz@example.com', null, '/img/usuario.svg', 'customer'], [$user['email'], $user['address'], $user['url_photo'], $user['role']]);
        self::assertStringContainsString('Luz', $this->get('/cuenta')->body);
    }

    public function testCannotChooseItsOwnRole(): void
    {
        $this->post('/registro', self::FORM + ['password' => self::PASSWORD, 'role' => 'admin']);
        self::assertSame('customer', self::$db->value("SELECT role FROM users WHERE email = 'luz@example.com'"));
    }

    public function testExplainsWhatIsWrong(): void
    {
        $response = $this->post('/registro', ['email' => 'no-es-correo', 'password' => 'corta'] + self::FORM);
        self::assertSame(422, $response->status);
        self::assertStringContainsString('correo válido', $response->body);
        self::assertStringContainsString('entre 10 y 72', $response->body);
        self::assertStringNotContainsString('corta', $response->body);
    }

    public function testEmailCannotBeRepeated(): void
    {
        $this->person('luz@example.com');
        self::assertStringContainsString('Ya hay una cuenta', $this->post('/registro', self::FORM + ['password' => self::PASSWORD])->body);
    }

    public function testAdminEditsAPerson(): void
    {
        $id = $this->person()['id'];
        $this->person('admin@example.com', 'admin');
        $this->login('admin@example.com');
        self::assertStringContainsString('value="Ana"', $this->get("/admin/usuarios/$id")->body);
        $this->assertRedirect('/admin/usuarios', $this->post("/admin/usuarios/$id", self::FORM + ['ide_number' => 'DEMO-1', 'address' => 'Calle 1', 'status' => '1']));
        $user = self::$db->one('SELECT * FROM users WHERE id = ?', [$id]);
        self::assertSame(['Luz', 'Demo', 'DEMO-1', 'Calle 1', true], [$user['firstname'], $user['lastname'], $user['ide_number'], $user['address'], $user['status']]);
    }

    public function testDeactivatedPersonIsSignedOut(): void
    {
        $id = $this->person()['id'];
        $this->login();
        self::$db->run('UPDATE users SET status = FALSE WHERE id = ?', [$id]);
        self::assertSame(303, $this->get('/cuenta')->status);
        self::assertSame(422, $this->login()->status);
    }

    public function testDeletesOnlyByPost(): void
    {
        $person = $this->person();
        $admin = $this->person('admin@example.com', 'admin');
        $this->login('admin@example.com');
        self::assertSame(404, $this->get("/admin/usuarios/{$person['id']}/borrar")->status);
        $this->post("/admin/usuarios/{$person['id']}/borrar");
        $this->post("/admin/usuarios/{$admin['id']}/borrar"); // la propia no se puede
        $rows = self::$db->all(self::PEOPLE . ' ORDER BY id');
        self::assertSame([['email' => "borrada-{$person['id']}", 'deleted' => true], ['email' => 'admin@example.com', 'deleted' => false]], $rows);
        self::assertSame($person['email'], $this->person($person['email'])['email']); // el correo queda libre
    }

    public function testChangingEmailNeedsThePassword(): void
    {
        $this->person();
        $this->login();
        self::assertSame(422, $this->post('/cuenta', self::FORM)->status);
        $this->assertRedirect('/cuenta', $this->post('/cuenta', self::FORM + ['current_password' => self::PASSWORD]));
        self::assertSame('luz@example.com', self::$db->value("SELECT email FROM users WHERE email NOT LIKE '%@feria.demo'"));
    }
}
