<?php

declare(strict_types=1);

namespace Market\Models;

/** Cuentas de una compra. El carrito y el pedido usan las mismas. */
final class Totals
{
    public const FREE_SHIPPING_FROM = 150_000;
    public const SHIPPING = 12_000;

    public readonly int $subtotal;
    public readonly int $discount;
    public readonly int $shipping;
    public readonly int $total;

    /**
     * @param array<array{price: int, quantity: int}> $items
     * @param bool $delivery true si se envía a domicilio; quien retira donde el emprendimiento no paga envío
     */
    public function __construct(array $items, int $percent = 0, bool $delivery = true)
    {
        $this->subtotal = array_sum(array_map(fn ($item) => $item['price'] * $item['quantity'], $items));
        $this->discount = intdiv($this->subtotal * $percent + 50, 100);
        $this->shipping = !$items || !$delivery || $this->subtotal - $this->discount >= self::FREE_SHIPPING_FROM ? 0 : self::SHIPPING;
        $this->total = $this->subtotal - $this->discount + $this->shipping;
    }
}
