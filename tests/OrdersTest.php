<?php

declare(strict_types=1);

use Market\Models\Totals;

final class OrdersTest extends ShopTestCase
{
    private const DELIVERY = ['delivery' => 'domicilio', 'address' => 'Calle 1 # 2-3', 'mobile_number' => '3000000000'];

    private function add(string $slug, int $quantity = 1): int
    {
        $id = $this->product($slug)['id'];
        $this->post('/carrito', ['product_id' => (string) $id]);
        if ($quantity > 1) {
            $this->post('/carrito/cantidad', ['product_id' => (string) $id, 'quantity' => (string) $quantity]);
        }

        return $id;
    }

    /** @param int $amount lo que la persona vio por los productos, sin el envío */
    private function pay(int $amount, array $delivery = self::DELIVERY): Market\Response
    {
        return $this->post('/pagar', $delivery + ['amount' => (string) $amount]);
    }

    public function testTotals(): void
    {
        $values = fn (Totals $t) => [$t->subtotal, $t->discount, $t->shipping, $t->total];
        self::assertSame([34900, 3490, 12000, 43410], $values(new Totals([['price' => 34900, 'quantity' => 1]], 10)));
        self::assertSame([150000, 0, 0, 150000], $values(new Totals([['price' => 50000, 'quantity' => 3]])));
        self::assertSame([150000, 15000, 12000, 147000], $values(new Totals([['price' => 150000, 'quantity' => 1]], 10)));
        self::assertSame([0, 0, 0, 0], $values(new Totals([])));
        self::assertSame([34900, 0, 0, 34900], $values(new Totals([['price' => 34900, 'quantity' => 1]], 0, false)), 'quien retira no paga envío');
    }

    public function testGuestCartIsKeptAfterLogin(): void
    {
        $this->person();
        $this->add('taza-lila', 2);
        $this->login();
        self::assertSame(2, self::$db->value('SELECT quantity FROM cart_items'));
        $this->post('/salir');
        $this->login();
        self::assertStringContainsString('Mi carrito (2)', $this->get('/carrito')->body);
    }

    public function testCompletesAnOrder(): void
    {
        $this->person();
        $this->login();
        $this->add('taza-lila', 3);
        $this->post('/carrito/cupon', ['code' => 'bienvenida10']);
        $this->assertRedirect('/pedidos/1', $this->pay(94230));
        self::assertSame(7, $this->product('taza-lila')['stock']);
        self::assertSame(0, self::$db->value('SELECT count(*) FROM cart_items'));
        self::assertStringContainsString('$ 106.230', $this->get('/pedidos/1')->body);

        $this->add('taza-lila');
        self::assertStringContainsString('ya lo usaste', urldecode($this->couponNotice('BIENVENIDA10')));
    }

    private function couponNotice(string $code): string
    {
        $this->post('/carrito/cupon', ['code' => $code]);

        return $this->get('/carrito')->body;
    }

    public function testThePriceComesFromTheDatabase(): void
    {
        $this->person();
        $this->login();
        $this->add('camara-foco');
        self::assertSame(409, $this->pay(1)->status);
        self::assertSame(0, self::$db->value('SELECT count(*) FROM orders'));
    }

    public function testCannotBuyMoreThanTheStock(): void
    {
        $this->person();
        $this->login();
        $id = $this->add('camara-foco', 5);
        self::$db->run('UPDATE products SET stock = 2 WHERE id = ?', [$id]);
        $this->assertRedirect('/carrito', $this->pay(5 * 899900));
        self::assertStringContainsString('Solo quedan 2 de Cámara Foco', $this->get('/carrito')->body);
        self::assertSame(2, $this->product('camara-foco')['stock']);
    }

    public function testOthersCannotSeeMyOrder(): void
    {
        $this->person();
        $this->login();
        $this->add('camara-foco');
        $this->pay(899900);
        self::assertSame(200, $this->get('/pedidos/1')->status);
        $this->person('otra@example.com');
        $this->session = new Market\Session();
        $this->login('otra@example.com');
        self::assertSame(404, $this->get('/pedidos/1')->status);
    }

    public function testTwoPeopleCannotBuyTheLastUnit(): void
    {
        $product = $this->product('camara-foco');
        self::$db->run('UPDATE products SET stock = 1 WHERE id = ?', [$product['id']]);
        $processes = [];
        foreach (range(1, 6) as $n) {
            $user = $this->person("persona$n@example.com");
            self::$db->run('INSERT INTO cart_items VALUES (?, ?, 1)', [$user['id'], $product['id']]);
            $code = sprintf('require %s; try { (new Market\Models\Orders(Market\Database::connect()))->place(%d, "domicilio", "Calle", "3000000000", null); echo "si"; } catch (Market\Rejected) { echo "no"; }', var_export(realpath(__DIR__ . '/../src/bootstrap.php'), true), $user['id']);
            $process = proc_open([PHP_BINARY, '-r', $code], [1 => ['pipe', 'w']], $pipes);
            $processes[] = [$process, $pipes[1]];
        }
        $answers = array_map(fn ($p) => [stream_get_contents($p[1]), proc_close($p[0])][0], $processes);
        sort($answers);
        self::assertSame(['no', 'no', 'no', 'no', 'no', 'si'], $answers);
        self::assertSame(0, $this->product('camara-foco')['stock']);
        self::assertSame(1, self::$db->value('SELECT count(*) FROM orders'));
    }

    public function testFavorites(): void
    {
        $id = $this->product('silla-miel')['id'];
        self::assertStringStartsWith('/entrar', $this->post('/favoritos', ['product_id' => "$id"])->headers['Location']);
        $this->person();
        $this->login();
        $this->post('/favoritos', ['product_id' => "$id"]);
        self::assertStringContainsString('Silla Miel', $this->get('/favoritos')->body);
        $this->post('/favoritos', ['product_id' => "$id"]);
        self::assertStringNotContainsString('Silla Miel', $this->get('/favoritos')->body);
    }

    public function testSearchIgnoresAccents(): void
    {
        self::assertStringContainsString('1 producto<', $this->get('/catalogo', ['q' => 'CAMARA'])->body);
        self::assertStringContainsString('1 producto<', $this->get('/catalogo', ['q' => 'cámara clásico'])->body);
    }
}
