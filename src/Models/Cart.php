<?php

declare(strict_types=1);

namespace Market\Models;

use Market\Database;
use Market\Rejected;
use Market\Session;

/** Sin cuenta, el carrito vive en la sesión; con cuenta, en la base de datos. */
final class Cart
{
    public const MAX = 10; // unidades por producto

    private ?array $items = null;

    public function __construct(private readonly Database $db, private readonly Session $session, private readonly ?int $userId)
    {
    }

    /** @return array<int, int> id del producto => cantidad */
    public function guestItems(): array
    {
        return $this->userId ? [] : $this->session->get('cart', []);
    }

    /** Productos con su cantidad. El precio siempre sale de la base de datos. */
    public function items(): array
    {
        if ($this->items !== null) {
            return $this->items;
        }
        $quantities = $this->userId
            ? array_column($this->db->all('SELECT product_id, quantity FROM cart_items WHERE user_id = ? ORDER BY added_at, product_id', [$this->userId]), 'quantity', 'product_id')
            : $this->guestItems();
        $products = (new Products($this->db))->byIds(array_keys($quantities));

        return $this->items = array_map(fn ($p) => $p + ['quantity' => $quantities[$p['id']]], $products);
    }

    public function count(): int
    {
        return array_sum(array_column($this->items(), 'quantity'));
    }

    /** Los emprendimientos de los productos del carrito, con su lugar de retiro. */
    public function sellers(): array
    {
        $sellers = [];
        foreach ($this->items() as $item) {
            $sellers[$item['seller_id']] ??= ['name' => $item['seller_name'], 'neighborhood' => $item['neighborhood'], 'pickup' => $item['seller_pickup']];
        }

        return $sellers;
    }

    /** Hay productos que ya no alcanzan. */
    public function shortage(): bool
    {
        return (bool) array_filter($this->items(), fn ($item) => $item['quantity'] > $item['stock']);
    }

    public function add(int $productId, int $quantity = 1): void
    {
        $current = array_column($this->items(), 'quantity', 'id')[$productId] ?? 0;
        $this->set($productId, $current + max(1, $quantity));
    }

    /** Deja esa cantidad; con 0 quita el producto. */
    public function set(int $productId, int $quantity): void
    {
        $this->items = null;
        $product = $quantity > 0 ? (new Products($this->db))->byIds([$productId])[0] ?? null : null;
        $quantity = min($quantity, self::MAX, $product['stock'] ?? 0);
        if ($this->userId) {
            if ($quantity < 1) {
                $this->db->run('DELETE FROM cart_items WHERE user_id = ? AND product_id = ?', [$this->userId, $productId]);
            } else {
                $this->db->run(
                    'INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)
                     ON CONFLICT (user_id, product_id) DO UPDATE SET quantity = excluded.quantity',
                    [$this->userId, $productId, $quantity],
                );
            }

            return;
        }
        $items = $this->guestItems();
        if ($quantity < 1) {
            unset($items[$productId]);
        } else {
            $items[$productId] = $quantity;
        }
        $this->session->set('cart', $items);
    }

    public function applyCoupon(string $code): void
    {
        $code = mb_strtoupper($code);
        if ($code !== '' && !$this->findCoupon($code)) {
            throw new Rejected('Ese cupón no existe o ya lo usaste.');
        }
        $this->session->set('coupon', $code ?: null);
    }

    /** @return ?array{code: string, percent: int} */
    public function coupon(): ?array
    {
        $code = $this->session->get('coupon');

        return $code ? $this->findCoupon($code) : null;
    }

    public function totals(bool $delivery = true): Totals
    {
        return new Totals($this->items(), $this->coupon()['percent'] ?? 0, $delivery);
    }

    public function forget(): void
    {
        $this->items = null;
        $this->session->set('coupon', null);
    }

    private function findCoupon(string $code): ?array
    {
        return $this->db->one(
            'SELECT code, percent FROM coupons c WHERE code = ? AND active AND NOT EXISTS (SELECT 1 FROM orders WHERE user_id = ? AND coupon_code = c.code)',
            [$code, $this->userId ?? 0],
        );
    }
}
