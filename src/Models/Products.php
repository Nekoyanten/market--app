<?php

declare(strict_types=1);

namespace Market\Models;

use Market\Database;

final class Products
{
    private const SELECT = 'SELECT p.*, c.slug AS category, c.name AS category_name, s.slug AS seller_slug, s.name AS seller_name, s.neighborhood, s.pickup AS seller_pickup
        FROM products p JOIN categories c ON c.id = p.category_id JOIN sellers s ON s.id = p.seller_id';
    // Lo que ve el público: productos activos de emprendimientos aprobados
    private const VISIBLE = "p.active AND s.status = 'approved'";
    private const ORDERS = [
        'recientes' => 'p.created_at DESC', 'precio-menor' => 'p.price', 'precio-mayor' => 'p.price DESC', 'nombre' => 'p.name',
    ];

    public function __construct(private readonly Database $db)
    {
    }

    public function categories(): array
    {
        return $this->db->all('SELECT id, slug, name FROM categories ORDER BY id');
    }

    public function search(string $text = '', string $category = '', bool $deals = false, string $order = 'recientes', int $limit = 60, int $seller = 0): array
    {
        $where = [self::VISIBLE];
        $params = [];
        foreach (preg_split('/\s+/', self::plain($text), 6, PREG_SPLIT_NO_EMPTY) as $word) {
            $where[] = "translate(lower(p.name || ' ' || p.variant || ' ' || p.description || ' ' || c.name || ' ' || s.name || ' ' || s.neighborhood), 'áéíóúüñ', 'aeiouun') LIKE ?";
            $params[] = '%' . addcslashes($word, '%_\\') . '%';
        }
        if ($category !== '') {
            $where[] = 'c.slug = ?';
            $params[] = $category;
        }
        if ($deals) {
            $where[] = 'p.previous_price IS NOT NULL';
        }
        if ($seller) {
            $where[] = 'p.seller_id = ?';
            $params[] = $seller;
        }
        // El orden sale de una lista fija: un nombre de columna no se puede enviar como parámetro
        $sort = self::ORDERS[$order] ?? self::ORDERS['recientes'];

        return $this->db->all(self::SELECT . ' WHERE ' . implode(' AND ', $where) . " ORDER BY $sort, p.id LIMIT $limit", $params);
    }

    public function findBySlug(string $slug): ?array
    {
        return $this->db->one(self::SELECT . ' WHERE ' . self::VISIBLE . ' AND p.slug = ?', [$slug]);
    }

    public function find(int $id): ?array
    {
        return $this->db->one(self::SELECT . ' WHERE p.id = ?', [$id]);
    }

    /** Solo si el producto es de ese emprendimiento: así nadie edita lo ajeno cambiando el número de la dirección. */
    public function findOwned(int $id, int $sellerId): ?array
    {
        return $this->db->one(self::SELECT . ' WHERE p.id = ? AND p.seller_id = ?', [$id, $sellerId]);
    }

    /** @param int[] $ids @return array[] en el mismo orden de los ids */
    public function byIds(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $found = array_column($this->db->all(self::SELECT . ' WHERE ' . self::VISIBLE . " AND p.id IN ($marks)", array_values($ids)), null, 'id');

        return array_values(array_filter(array_map(fn ($id) => $found[$id] ?? null, $ids)));
    }

    /** Productos parecidos a los del carrito que todavía no están en él. */
    public function suggestions(array $cartIds, int $limit = 2): array
    {
        $marks = implode(',', array_fill(0, count($cartIds) ?: 1, '?'));
        $ids = $cartIds ?: [0];

        return $this->db->all(
            self::SELECT . ' WHERE ' . self::VISIBLE . " AND p.stock > 0 AND p.id NOT IN ($marks)
             ORDER BY (p.category_id IN (SELECT category_id FROM products WHERE id IN ($marks))) DESC, p.created_at DESC LIMIT $limit",
            [...$ids, ...$ids],
        );
    }

    public function forAdmin(): array
    {
        return $this->db->all(self::SELECT . ' ORDER BY p.name');
    }

    public function forSeller(int $sellerId): array
    {
        return $this->db->all(self::SELECT . ' WHERE p.seller_id = ? ORDER BY p.active DESC, p.created_at DESC', [$sellerId]);
    }

    public function update(int $id, int $price, ?int $previousPrice, int $stock, bool $active): void
    {
        $this->db->run('UPDATE products SET price = ?, previous_price = ?, stock = ?, active = ? WHERE id = ?', [$price, $previousPrice, $stock, $active, $id]);
    }

    /** @param array{category_id: int, name: string, variant: string, description: string, price: int, previous_price: ?int, stock: int, active: bool} $data */
    public function create(int $sellerId, array $data, string $image): int
    {
        return $this->db->value(
            'INSERT INTO products (seller_id, category_id, slug, name, variant, description, image, price, previous_price, stock, active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) RETURNING id',
            [$sellerId, $data['category_id'], $this->freeSlug($data['name']), $data['name'], $data['variant'], $data['description'], $image,
             $data['price'], $data['previous_price'], $data['stock'], $data['active']],
        );
    }

    public function edit(int $id, array $data): void
    {
        $this->db->run(
            'UPDATE products SET category_id = ?, name = ?, variant = ?, description = ?, price = ?, previous_price = ?, stock = ?, active = ? WHERE id = ?',
            [$data['category_id'], $data['name'], $data['variant'], $data['description'], $data['price'], $data['previous_price'], $data['stock'], $data['active'], $id],
        );
    }

    /** Cambia la foto y devuelve la anterior, para borrarla. */
    public function setImage(int $id, string $url): string
    {
        $old = (string) $this->db->value('SELECT image FROM products WHERE id = ?', [$id]);
        $this->db->run('UPDATE products SET image = ? WHERE id = ?', [$url, $id]);

        return $old;
    }

    /** Números para la portada: lo que la feria le deja al barrio. */
    public function impact(): array
    {
        return $this->db->one(
            "SELECT (SELECT count(*) FROM sellers WHERE status = 'approved') AS sellers,
                    (SELECT count(DISTINCT neighborhood) FROM sellers WHERE status = 'approved') AS neighborhoods,
                    (SELECT count(*) FROM products p JOIN sellers s ON s.id = p.seller_id WHERE " . self::VISIBLE . ") AS products,
                    (SELECT coalesce(sum(i.price * i.quantity), 0) FROM order_items i
                       JOIN order_sellers os ON os.order_id = i.order_id AND os.seller_id = i.seller_id WHERE os.status = 'entregado') AS sold",
        );
    }

    private function freeSlug(string $name): string
    {
        $base = substr(trim(preg_replace('/[^a-z0-9]+/', '-', self::plain($name)), '-') ?: 'producto', 0, 50);
        $taken = array_column($this->db->all('SELECT slug FROM products WHERE slug = ? OR slug LIKE ?', [$base, "$base-%"]), 'slug');
        for ($slug = $base, $n = 2; in_array($slug, $taken, true); $n++) {
            $slug = "$base-$n";
        }

        return $slug;
    }

    public static function plain(string $text): string
    {
        return strtr(mb_strtolower($text), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    }
}
