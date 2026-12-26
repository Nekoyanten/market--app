<?php

declare(strict_types=1);

namespace Market\Models;

use Market\Database;

final class Favorites
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return int[] */
    public function ids(int $userId): array
    {
        return array_column($this->db->all('SELECT product_id FROM favorites WHERE user_id = ? ORDER BY added_at DESC', [$userId]), 'product_id');
    }

    /** Agrega o quita. Devuelve true si quedó en favoritos. */
    public function toggle(int $userId, int $productId): bool
    {
        if ($this->db->run('DELETE FROM favorites WHERE user_id = ? AND product_id = ?', [$userId, $productId])->rowCount()) {
            return false;
        }

        return (bool) $this->db->run(
            'INSERT INTO favorites (user_id, product_id) SELECT ?, id FROM products WHERE id = ? AND active ON CONFLICT DO NOTHING',
            [$userId, $productId],
        )->rowCount();
    }
}
