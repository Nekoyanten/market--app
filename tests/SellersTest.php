<?php

declare(strict_types=1);

use Market\Models\{Products, Sellers};

/** La parte pública de la feria y el camino para empezar a vender. */
final class SellersTest extends ShopTestCase
{
    private const STORE = [
        'name' => 'Huerta de Ana', 'story' => 'Cultivo hortalizas sin químicos en el patio.', 'neighborhood' => 'Villa Luz',
        'phone' => '3001234567', 'pickup' => 'Calle 5 # 3-10, sábados en la mañana', 'accept' => '1',
    ];

    public function testThePublicSeesOnlyApprovedSellers(): void
    {
        $list = $this->get('/emprendedores')->body;
        self::assertStringContainsString('Barro Vivo', $list);
        self::assertStringNotContainsString('Panadería Doña Rosa', $list, 'la solicitud pendiente no se muestra');
        self::assertSame(404, $this->get('/emprendedor/panaderia-dona-rosa')->status);

        $profile = $this->get('/emprendedor/barro-vivo');
        self::assertSame(200, $profile->status);
        self::assertStringContainsString('Taza Lila', $profile->body);
        self::assertStringContainsString('https://wa.me/573001112233', $profile->body);
        self::assertStringNotContainsString('Audífonos Nube', $profile->body, 'solo sus productos');
    }

    public function testFiltersByNeighborhood(): void
    {
        $body = $this->get('/emprendedores', ['barrio' => 'El Prado'])->body;
        self::assertStringContainsString('Barro Vivo', $body);
        self::assertStringContainsString('Taller Miel', $body);
        self::assertStringNotContainsString('ReTec', $body);
        self::assertSame(404, $this->get('/emprendedores', ['barrio' => 'No existe'])->status);
    }

    public function testTheProductPageSaysWhoMakesIt(): void
    {
        $body = $this->get('/producto/taza-lila')->body;
        self::assertStringContainsString('href="/emprendedor/barro-vivo"', $body);
        self::assertStringContainsString('Más de Barro Vivo', $body);
        self::assertStringContainsString('Lámpara Duna', $body);
    }

    public function testSearchFindsSellersAndNeighborhoods(): void
    {
        self::assertStringContainsString('4 productos<', $this->get('/catalogo', ['q' => 'retec'])->body);
        self::assertStringContainsString('Planta Selva', $this->get('/catalogo', ['q' => 'los pinos'])->body);
    }

    public function testGuestsMustSignInToApply(): void
    {
        self::assertStringContainsString('/registro?volver=%2Fvender', $this->get('/vender')->body);
        self::assertStringStartsWith('/entrar', $this->post('/vender', self::STORE)->headers['Location']);
        self::assertSame(0, self::$db->value("SELECT count(*) FROM sellers WHERE name = 'Huerta de Ana'"));
    }

    public function testApplyingCreatesAPendingRequest(): void
    {
        $this->person();
        $this->login();
        $this->assertRedirect('/vender', $this->post('/vender', self::STORE));
        $store = self::$db->one("SELECT * FROM sellers WHERE name = 'Huerta de Ana'");
        self::assertSame(['huerta-de-ana', 'pending'], [$store['slug'], $store['status']]);
        self::assertStringContainsString('En revisión', $this->get('/vender')->body);

        $this->assertRedirect('/vender', $this->get('/panel'));
        self::assertSame(404, $this->get('/emprendedor/huerta-de-ana')->status);

        $this->post('/vender', ['name' => 'Otra'] + self::STORE);
        self::assertSame(1, self::$db->value('SELECT count(*) FROM sellers WHERE user_id = ?', [$store['user_id']]), 'una cuenta, un emprendimiento');
    }

    public function testTheRulesMustBeAccepted(): void
    {
        $this->person();
        $this->login();
        $response = $this->post('/vender', ['accept' => ''] + self::STORE);
        self::assertSame(422, $response->status);
        self::assertStringContainsString('acepta las reglas', $response->body);
        $response = $this->post('/vender', ['phone' => 'abc', 'story' => ''] + self::STORE);
        self::assertStringContainsString('Escribe un teléfono', $response->body);
        self::assertStringContainsString('Cuenta en pocas líneas', $response->body);
    }

    public function testAdminApprovesAndThePanelOpens(): void
    {
        $rosa = self::$db->one("SELECT * FROM sellers WHERE slug = 'panaderia-dona-rosa'");
        $this->person('admin@example.com', 'admin');
        $this->login('admin@example.com');
        self::assertStringContainsString('Panadería Doña Rosa', $this->get('/admin/emprendedores', ['estado' => 'pending'])->body);
        $this->assertRedirect('/admin/emprendedores', $this->post("/admin/emprendedores/{$rosa['id']}", ['status' => 'approved', 'note' => 'Bienvenida a la feria']));

        $this->loginSeller('rosa@feria.demo');
        self::assertSame(200, $this->get('/panel')->status);
        self::assertSame(200, $this->get('/emprendedor/panaderia-dona-rosa')->status);
        self::assertSame('Bienvenida a la feria', self::$db->value('SELECT review_note FROM sellers WHERE id = ?', [$rosa['id']]));
    }

    public function testAdminCannotSendBackToPending(): void
    {
        $this->person('admin@example.com', 'admin');
        $this->login('admin@example.com');
        $this->post('/admin/emprendedores/1', ['status' => 'pending']);
        $this->post('/admin/emprendedores/1', ['status' => 'cualquiera']);
        self::assertSame('approved', self::$db->value('SELECT status FROM sellers WHERE id = 1'));
    }

    public function testPausingHidesTheProducts(): void
    {
        $taza = $this->product('taza-lila');
        self::$db->run("UPDATE sellers SET status = 'paused', review_note = 'Revisa tus precios' WHERE slug = 'barro-vivo'");
        self::assertStringNotContainsString('Taza Lila', $this->get('/catalogo')->body);
        self::assertSame(404, $this->get('/producto/taza-lila')->status);
        self::assertSame(404, $this->get('/emprendedor/barro-vivo')->status);

        $this->post('/carrito', ['product_id' => (string) $taza['id']]);
        self::assertStringNotContainsString('Taza Lila', $this->get('/carrito')->body, 'no se puede agregar al carrito');

        $this->loginSeller();
        $this->assertRedirect('/vender', $this->get('/panel/productos'));
        self::assertStringContainsString('Revisa tus precios', $this->get('/vender')->body);
    }

    public function testSlugsAreReadableAndUnique(): void
    {
        $sellers = new Sellers(self::$db);
        self::assertSame('barro-vivo-2', $sellers->freeSlug('Barro Vivo'));
        self::assertSame('panaderia-dona-rosa-2', $sellers->freeSlug('Panadería Doña Rosa'));
        self::assertSame('el-nino-la-nina', $sellers->freeSlug('  El Niño & la Niña!! '));
        self::assertSame('emprendimiento', $sellers->freeSlug('¡¡!!'));
    }

    public function testHomeShowsTheImpactOnTheNeighborhood(): void
    {
        $impact = (new Products(self::$db))->impact();
        self::assertSame([7, 5, 16, 0], [$impact['sellers'], $impact['neighborhoods'], $impact['products'], $impact['sold']]);
        $body = $this->get('/')->body;
        self::assertStringContainsString('que se quedaron en el barrio', $body);
        self::assertStringContainsString('Conoce a quienes lo hacen', $body);
    }
}
