<?php

declare(strict_types=1);

namespace Market\Models;

use Market\Database;
use Market\Rejected;

final class Orders
{
    public const STATUS = ['nuevo' => 'Nuevo', 'preparando' => 'Preparando', 'listo' => 'Listo para entregar', 'entregado' => 'Entregado', 'cancelado' => 'Cancelado'];
    /** A qué estados se puede pasar desde cada uno. Entregado y cancelado ya no cambian. */
    public const NEXT = ['nuevo' => ['preparando', 'cancelado'], 'preparando' => ['listo', 'cancelado'], 'listo' => ['entregado', 'cancelado'], 'entregado' => [], 'cancelado' => []];

    public function __construct(private readonly Database $db)
    {
    }

    /**
     * Convierte el carrito en un pedido.
     * Las filas quedan reservadas hasta terminar: si dos personas compran la última unidad, solo una lo logra.
     */
    public function place(int $userId, string $delivery, string $address, string $mobile, ?string $couponCode): int
    {
        if (!in_array($delivery, ['domicilio', 'retiro'], true)) {
            throw new Rejected('Elige cómo recibir el pedido.');
        }

        return $this->db->transaction(function () use ($userId, $delivery, $address, $mobile, $couponCode): int {
            $this->db->run('SELECT 1 FROM users WHERE id = ? FOR UPDATE', [$userId]); // evita el doble clic en «Confirmar»
            $items = $this->db->all(
                "SELECT p.id, p.seller_id, p.name, p.price, p.stock, p.active AND s.status = 'approved' AS active, ci.quantity
                 FROM cart_items ci JOIN products p ON p.id = ci.product_id JOIN sellers s ON s.id = p.seller_id
                 WHERE ci.user_id = ? ORDER BY p.id FOR UPDATE OF p",
                [$userId],
            );
            if (!$items) {
                throw new Rejected('Tu carrito está vacío.');
            }
            foreach ($items as $item) {
                if (!$item['active'] || $item['stock'] < $item['quantity']) {
                    throw new Rejected($item['active'] && $item['stock'] > 0 ? "Solo quedan {$item['stock']} de {$item['name']}." : "{$item['name']} ya no está disponible.");
                }
            }
            $coupon = $couponCode === null ? null : $this->db->one(
                'SELECT code, percent FROM coupons WHERE code = ? AND active AND NOT EXISTS (SELECT 1 FROM orders WHERE user_id = ? AND coupon_code = ?)',
                [$couponCode, $userId, $couponCode],
            );
            $totals = new Totals($items, $coupon['percent'] ?? 0, $delivery === 'domicilio');
            $orderId = $this->db->value(
                'INSERT INTO orders (user_id, delivery, address, mobile, coupon_code, subtotal, discount, shipping, total) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) RETURNING id',
                [$userId, $delivery, $delivery === 'domicilio' ? $address : '', $mobile, $coupon['code'] ?? null, $totals->subtotal, $totals->discount, $totals->shipping, $totals->total],
            );
            foreach (array_unique(array_column($items, 'seller_id')) as $sellerId) {
                $this->db->run('INSERT INTO order_sellers (order_id, seller_id) VALUES (?, ?)', [$orderId, $sellerId]);
            }
            foreach ($items as $item) {
                $this->db->run(
                    'INSERT INTO order_items (order_id, seller_id, product_id, name, price, quantity) VALUES (?, ?, ?, ?, ?, ?)',
                    [$orderId, $item['seller_id'], $item['id'], $item['name'], $item['price'], $item['quantity']],
                );
                $this->db->run('UPDATE products SET stock = stock - ? WHERE id = ?', [$item['quantity'], $item['id']]);
            }
            $this->db->run('DELETE FROM cart_items WHERE user_id = ?', [$userId]);

            return $orderId;
        });
    }

    public function forUser(int $userId): array
    {
        return $this->db->all(
            "SELECT o.*, (SELECT sum(quantity) FROM order_items WHERE order_id = o.id) AS units,
                    (SELECT string_agg(DISTINCT status, ',') FROM order_sellers WHERE order_id = o.id) AS statuses
             FROM orders o WHERE user_id = ? ORDER BY id DESC",
            [$userId],
        );
    }

    /** Solo si el pedido es de esa persona. Los productos vienen agrupados por emprendimiento. */
    public function find(int $id, int $userId): ?array
    {
        $order = $this->db->one('SELECT * FROM orders WHERE id = ? AND user_id = ?', [$id, $userId]);
        if (!$order) {
            return null;
        }
        $parts = $this->db->all(
            'SELECT os.seller_id, os.status, os.updated_at, s.name, s.slug, s.phone, s.pickup, s.neighborhood
             FROM order_sellers os JOIN sellers s ON s.id = os.seller_id WHERE os.order_id = ? ORDER BY s.name',
            [$id],
        );

        return $order + ['parts' => $this->withItems($id, $parts)];
    }

    /** Lo que le compraron a un emprendimiento: solo sus productos, nunca los de otros. */
    public function forSeller(int $sellerId, string $status = ''): array
    {
        $parts = $this->db->all(
            "SELECT os.order_id, os.seller_id, os.status, os.updated_at, o.created_at, o.delivery, o.address, o.mobile, u.firstname, u.lastname
             FROM order_sellers os JOIN orders o ON o.id = os.order_id JOIN users u ON u.id = o.user_id
             WHERE os.seller_id = ? AND (? = '' OR os.status = ?)
             ORDER BY os.status IN ('entregado', 'cancelado'), o.id DESC LIMIT 100",
            [$sellerId, $status, $status],
        );
        foreach ($parts as &$part) {
            $part = $this->withItems($part['order_id'], [$part])[0];
        }

        return $parts;
    }

    /** Cuántos pedidos hay en cada estado, para el panel. */
    public function countsForSeller(int $sellerId): array
    {
        $counts = array_column($this->db->all('SELECT status, count(*) AS n FROM order_sellers WHERE seller_id = ? GROUP BY status', [$sellerId]), 'n', 'status');
        $sold = (int) $this->db->value(
            "SELECT coalesce(sum(i.price * i.quantity), 0) FROM order_items i JOIN order_sellers os USING (order_id, seller_id) WHERE os.seller_id = ? AND os.status = 'entregado'",
            [$sellerId],
        );

        return array_map('intval', $counts + array_fill_keys(array_keys(self::STATUS), 0)) + ['sold' => $sold];
    }

    /**
     * Avanza el estado de lo que un emprendimiento tiene que entregar en un pedido.
     * Si lo cancela, las unidades vuelven a estar disponibles.
     */
    public function advance(int $orderId, int $sellerId, string $status): void
    {
        $this->db->transaction(function () use ($orderId, $sellerId, $status): void {
            $current = $this->db->value('SELECT status FROM order_sellers WHERE order_id = ? AND seller_id = ? FOR UPDATE', [$orderId, $sellerId]);
            if ($current === false) {
                throw new Rejected('Ese pedido no es tuyo.');
            }
            if (!in_array($status, self::NEXT[$current], true)) {
                throw new Rejected('Un pedido «' . self::STATUS[$current] . '» no puede pasar a ese estado.');
            }
            $this->db->run('UPDATE order_sellers SET status = ?, updated_at = now() WHERE order_id = ? AND seller_id = ?', [$status, $orderId, $sellerId]);
            if ($status === 'cancelado') {
                $this->db->run(
                    'UPDATE products p SET stock = p.stock + i.quantity FROM order_items i WHERE i.product_id = p.id AND i.order_id = ? AND i.seller_id = ?',
                    [$orderId, $sellerId],
                );
            }
        });
    }

    private function withItems(int $orderId, array $parts): array
    {
        $items = $this->db->all(
            'SELECT i.*, p.image, p.slug FROM order_items i JOIN products p ON p.id = i.product_id WHERE i.order_id = ? ORDER BY i.name',
            [$orderId],
        );
        foreach ($parts as &$part) {
            $part['items'] = array_values(array_filter($items, fn ($item) => $item['seller_id'] === $part['seller_id']));
            $part['amount'] = array_sum(array_map(fn ($item) => $item['price'] * $item['quantity'], $part['items']));
        }

        return $parts;
    }
}
