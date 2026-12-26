<?php

declare(strict_types=1);

/** El panel de cada emprendimiento: sus productos, sus fotos y sus pedidos. */
final class PanelTest extends ShopTestCase
{
    private const PRODUCT = [
        'name' => 'Matera Luna', 'variant' => 'Mediana', 'description' => 'Matera de barro con plato.',
        'category_id' => '4', 'price' => '45.900', 'previous_price' => '', 'stock' => '6', 'active' => '1',
    ];

    public function testEveryPanelRouteNeedsAnApprovedSeller(): void
    {
        $routes = array_filter(require __DIR__ . '/../src/routes.php', fn ($route) => str_starts_with($route[1], '/panel'));
        self::assertNotEmpty($routes);
        $visit = fn (string $method, string $path) => $method === 'GET' ? $this->get(str_replace('{id}', '1', $path)) : $this->post(str_replace('{id}', '1', $path), ['status' => 'cancelado']);
        foreach ($routes as [$method, $path]) {
            self::assertStringStartsWith('/entrar', $visit($method, $path)->headers['Location'] ?? '', "$method $path sin sesión");
        }
        $this->person();
        $this->login();
        foreach ($routes as [$method, $path]) {
            $this->assertRedirect('/vender', $visit($method, $path));
        }
        $this->loginSeller('rosa@feria.demo'); // solicitud pendiente
        foreach ($routes as [$method, $path]) {
            $this->assertRedirect('/vender', $visit($method, $path));
        }
        $this->loginSeller();
        self::assertSame(200, $this->get('/panel')->status);
    }

    public function testPublishesAProductWithAPhoto(): void
    {
        $store = $this->loginSeller();
        $response = $this->post('/panel/productos', self::PRODUCT, ['image' => $this->upload(1600, 1000)]);
        $this->assertRedirect('/panel/productos', $response);

        $product = $this->product('matera-luna');
        self::assertSame([$store['id'], 45900, 6, true], [$product['seller_id'], $product['price'], $product['stock'], $product['active']]);
        self::assertMatchesRegularExpression('~^/imagen/[a-f0-9]{32}$~', $product['image']);

        $image = $this->get($product['image']);
        self::assertSame('image/webp', $image->headers['Content-Type']);
        self::assertStringContainsString('immutable', $image->headers['Cache-Control']);
        self::assertSame([720, 800], array_slice(getimagesizefromstring($image->body), 0, 2), 'se recorta al tamaño de las fichas');

        $this->session = new Market\Session();
        self::assertStringContainsString('Matera Luna', $this->get('/emprendedor/barro-vivo')->body);
        self::assertStringContainsString('Matera Luna', $this->get('/catalogo', ['q' => 'matera'])->body);
    }

    public function testOnlyRealImagesArePublished(): void
    {
        $this->loginSeller();
        $fake = tempnam(sys_get_temp_dir(), 'img');
        file_put_contents($fake, '<?php system($_GET["c"]); ?>');
        $response = $this->post('/panel/productos', self::PRODUCT, ['image' => ['tmp_name' => $fake, 'error' => UPLOAD_ERR_OK, 'name' => 'foto.jpg', 'size' => 30]]);
        self::assertSame(422, $response->status);
        self::assertStringContainsString('Usa una imagen JPG, PNG o WebP', $response->body);
        self::assertSame(0, self::$db->value('SELECT count(*) FROM images'));

        // Una imagen real con código pegado al final: se publica, pero el código desaparece al redibujarla
        $this->post('/panel/productos', self::PRODUCT, ['image' => $this->upload(extra: '<?php echo "hola"; ?>')]);
        $body = $this->get($this->product('matera-luna')['image'])->body;
        self::assertStringNotContainsString('<?php', $body);
    }

    public function testExplainsWhatIsMissing(): void
    {
        $this->loginSeller();
        $response = $this->post('/panel/productos', ['price' => 'gratis', 'previous_price' => '100', 'category_id' => '99'] + self::PRODUCT);
        self::assertSame(422, $response->status);
        foreach (['Sube una foto', 'Escribe un precio', 'Elige una categoría'] as $message) {
            self::assertStringContainsString($message, $response->body);
        }
        $response = $this->post('/panel/productos', ['previous_price' => '40000'] + self::PRODUCT, ['image' => $this->upload()]);
        self::assertStringContainsString('mayor que el actual', $response->body);
        self::assertSame(0, self::$db->value("SELECT count(*) FROM products WHERE name = 'Matera Luna'"));
    }

    public function testCannotTouchAnotherSellersProduct(): void
    {
        $audifonos = $this->product('audifonos-nube'); // es de ReTec
        $this->loginSeller(); // Marta, de Barro Vivo
        self::assertSame(404, $this->get("/panel/productos/{$audifonos['id']}")->status);
        self::assertSame(404, $this->post("/panel/productos/{$audifonos['id']}", ['price' => '1000'] + self::PRODUCT)->status);
        self::assertSame($audifonos['price'], $this->product('audifonos-nube')['price']);
        self::assertStringNotContainsString('Audífonos Nube', $this->get('/panel/productos')->body);
    }

    public function testTheSellerComesFromTheSessionNotTheForm(): void
    {
        $store = $this->loginSeller();
        $retec = self::$db->value("SELECT id FROM sellers WHERE slug = 'retec'");
        $this->post('/panel/productos', ['seller_id' => (string) $retec] + self::PRODUCT, ['image' => $this->upload()]);
        self::assertSame($store['id'], $this->product('matera-luna')['seller_id']);
    }

    public function testEditingReplacesTheOldPhoto(): void
    {
        $this->loginSeller();
        $this->post('/panel/productos', self::PRODUCT, ['image' => $this->upload()]);
        $product = $this->product('matera-luna');
        $this->assertRedirect('/panel/productos', $this->post("/panel/productos/{$product['id']}", ['price' => '39900', 'active' => ''] + self::PRODUCT, ['image' => $this->upload(500, 500)]));
        $edited = $this->product('matera-luna');
        self::assertSame([39900, false], [$edited['price'], $edited['active']]);
        self::assertNotSame($product['image'], $edited['image']);
        self::assertSame(1, self::$db->value('SELECT count(*) FROM images'), 'la foto anterior se borra');
        self::assertSame(404, $this->get($product['image'])->status);
        self::assertStringNotContainsString('Matera Luna', $this->get('/catalogo')->body, 'oculto no se muestra');
    }

    public function testStorePhotoAndStory(): void
    {
        $store = $this->loginSeller();
        $data = ['name' => 'Barro Vivo Taller', 'story' => 'Nueva historia.', 'neighborhood' => 'El Prado', 'phone' => '3001112233', 'pickup' => 'En el taller'];
        $this->assertRedirect('/panel/tienda', $this->post('/panel/tienda', $data, ['photo' => $this->upload(2000, 1500)]));
        $saved = self::$db->one('SELECT * FROM sellers WHERE id = ?', [$store['id']]);
        self::assertSame(['Barro Vivo Taller', 'barro-vivo'], [$saved['name'], $saved['slug']], 'el enlace no cambia con el nombre');
        self::assertSame([1200, 600], array_slice(getimagesizefromstring($this->get($saved['photo'])->body), 0, 2));
    }

    public function testAnOrderIsSplitBySeller(): void
    {
        $order = $this->buy(['taza-lila', 'audifonos-nube']);
        self::assertSame(2, self::$db->value('SELECT count(*) FROM order_sellers WHERE order_id = ?', [$order]));

        $this->loginSeller();
        $marta = $this->get('/panel/pedidos')->body;
        self::assertStringContainsString('Taza Lila', $marta);
        self::assertStringNotContainsString('Audífonos Nube', $marta, 'cada uno ve solo su parte');
        self::assertStringContainsString('$ 34.900', $marta);

        $this->loginSeller('andres@feria.demo');
        self::assertStringContainsString('Audífonos Nube', $this->get('/panel/pedidos')->body);
    }

    public function testTheStatusFollowsTheSteps(): void
    {
        $order = $this->buy(['taza-lila']);
        $this->loginSeller();
        $this->post("/panel/pedidos/$order", ['status' => 'entregado']);
        self::assertSame('nuevo', $this->stage($order), 'no se salta pasos');
        foreach (['preparando', 'listo', 'entregado'] as $step) {
            $this->post("/panel/pedidos/$order", ['status' => $step]);
            self::assertSame($step, $this->stage($order));
        }
        $this->post("/panel/pedidos/$order", ['status' => 'cancelado']);
        self::assertSame('entregado', $this->stage($order), 'lo entregado ya no cambia');
        self::assertSame(34900, (new Market\Models\Products(self::$db))->impact()['sold']);

        $this->session = $this->buyer;
        self::assertStringContainsString('Entregado', $this->get("/pedidos/$order")->body);
    }

    public function testCancellingReturnsTheUnits(): void
    {
        $order = $this->buy(['taza-lila', 'audifonos-nube']);
        self::assertSame(9, $this->product('taza-lila')['stock']);
        $this->loginSeller();
        $this->post("/panel/pedidos/$order", ['status' => 'cancelado']);
        self::assertSame(10, $this->product('taza-lila')['stock']);
        self::assertSame(9, $this->product('audifonos-nube')['stock'], 'la parte de ReTec sigue en pie');
        self::assertSame('nuevo', self::$db->value("SELECT os.status FROM order_sellers os JOIN sellers s ON s.id = os.seller_id WHERE s.slug = 'retec'"));
    }

    public function testCannotMoveAnotherSellersOrder(): void
    {
        $order = $this->buy(['taza-lila']); // solo de Barro Vivo
        $this->loginSeller('andres@feria.demo');
        $this->post("/panel/pedidos/$order", ['status' => 'cancelado']);
        self::assertSame('nuevo', $this->stage($order));
        self::assertSame(9, $this->product('taza-lila')['stock']);
    }

    public function testPickupIsFreeAndNeedsNoAddress(): void
    {
        $order = $this->buy(['taza-lila'], ['delivery' => 'retiro', 'address' => '']);
        self::assertSame(['retiro', '', 0, 34900], array_values(self::$db->one('SELECT delivery, address, shipping, total FROM orders WHERE id = ?', [$order])));
        self::assertStringContainsString('Calle 12 # 4-20', $this->get("/pedidos/$order")->body, 'dice dónde retirar');
    }

    public function testHomeDeliveryNeedsAnAddress(): void
    {
        $this->person();
        $this->login();
        $this->post('/carrito', ['product_id' => (string) $this->product('taza-lila')['id']]);
        $response = $this->post('/pagar', ['delivery' => 'domicilio', 'address' => '', 'mobile_number' => '3000000000', 'amount' => '34900']);
        self::assertSame(422, $response->status);
        self::assertStringContainsString('Escribe la dirección', $response->body);
    }

    private ?Market\Session $buyer = null;

    /** Ana compra una unidad de cada producto y queda con su sesión guardada. */
    private function buy(array $slugs, array $delivery = ['delivery' => 'domicilio', 'address' => 'Calle 1 # 2-3']): int
    {
        $this->person();
        $this->session = new Market\Session();
        $this->login();
        $amount = 0;
        foreach ($slugs as $slug) {
            $product = $this->product($slug);
            $this->post('/carrito', ['product_id' => (string) $product['id']]);
            $amount += $product['price'];
        }
        $response = $this->post('/pagar', $delivery + ['mobile_number' => '3000000000', 'amount' => (string) $amount]);
        self::assertSame(303, $response->status);
        $this->buyer = $this->session;

        return (int) basename($response->headers['Location']);
    }

    private function stage(int $order): string
    {
        return self::$db->value("SELECT os.status FROM order_sellers os JOIN sellers s ON s.id = os.seller_id WHERE os.order_id = ? AND s.slug = 'barro-vivo'", [$order]);
    }
}
