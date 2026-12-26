<?php

declare(strict_types=1);

namespace Market\Models;

use Market\Database;
use Market\Rejected;

/** Los emprendimientos de la feria y su revisión. */
final class Sellers
{
    public const STATUS = ['pending' => 'En revisión', 'approved' => 'Aprobado', 'paused' => 'Pausado', 'rejected' => 'No aprobado'];
    private const LIST = "SELECT s.*, u.firstname, u.lastname, u.email,
        (SELECT count(*) FROM products p WHERE p.seller_id = s.id AND p.active) AS products
        FROM sellers s JOIN users u ON u.id = s.user_id";

    public function __construct(private readonly Database $db)
    {
    }

    public function forUser(int $userId): ?array
    {
        return $this->db->one('SELECT * FROM sellers WHERE user_id = ?', [$userId]);
    }

    public function find(int $id): ?array
    {
        return $this->db->one(self::LIST . ' WHERE s.id = ?', [$id]);
    }

    /** Solo los aprobados tienen página pública. */
    public function findPublic(string $slug): ?array
    {
        return $this->db->one(self::LIST . " WHERE s.slug = ? AND s.status = 'approved'", [$slug]);
    }

    public function approved(string $neighborhood = ''): array
    {
        return $this->db->all(
            self::LIST . " WHERE s.status = 'approved' AND (? = '' OR s.neighborhood = ?) ORDER BY s.reviewed_at DESC, s.id",
            [$neighborhood, $neighborhood],
        );
    }

    /** @return string[] los barrios con al menos un emprendimiento aprobado */
    public function neighborhoods(): array
    {
        return array_column($this->db->all("SELECT DISTINCT neighborhood FROM sellers WHERE status = 'approved' ORDER BY neighborhood"), 'neighborhood');
    }

    /** Primero lo que espera revisión. */
    public function forAdmin(string $status = ''): array
    {
        return $this->db->all(
            self::LIST . " WHERE ? = '' OR s.status = ? ORDER BY s.status <> 'pending', s.created_at DESC",
            [$status, $status],
        );
    }

    /** @param array{name: string, story: string, neighborhood: string, phone: string, pickup: string} $data */
    public function apply(int $userId, array $data): array
    {
        if ($this->forUser($userId)) {
            throw new Rejected('Tu cuenta ya tiene un emprendimiento.');
        }

        return $this->db->one(
            'INSERT INTO sellers (user_id, slug, name, story, neighborhood, phone, pickup) VALUES (?, ?, ?, ?, ?, ?, ?) RETURNING *',
            [$userId, $this->freeSlug($data['name']), $data['name'], $data['story'], $data['neighborhood'], $data['phone'], $data['pickup']],
        );
    }

    /** El enlace público no cambia al editar el nombre, para no romper los enlaces que ya se compartieron. */
    public function update(int $id, array $data): void
    {
        $this->db->run(
            'UPDATE sellers SET name = ?, story = ?, neighborhood = ?, phone = ?, pickup = ? WHERE id = ?',
            [$data['name'], $data['story'], $data['neighborhood'], $data['phone'], $data['pickup'], $id],
        );
    }

    public function setPhoto(int $id, string $url): ?string
    {
        $old = $this->db->value('SELECT photo FROM sellers WHERE id = ?', [$id]);
        $this->db->run('UPDATE sellers SET photo = ? WHERE id = ?', [$url, $id]);

        return $old ?: null;
    }

    public function review(int $id, string $status, string $note): void
    {
        if (!isset(self::STATUS[$status]) || $status === 'pending') {
            throw new Rejected('Elige aprobar, pausar o rechazar.');
        }
        $this->db->run('UPDATE sellers SET status = ?, review_note = ?, reviewed_at = now() WHERE id = ?', [$status, $note ?: null, $id]);
    }

    /** «Panadería Doña Rosa» → panaderia-dona-rosa; si ya existe, panaderia-dona-rosa-2. */
    public function freeSlug(string $name): string
    {
        $base = substr(trim(preg_replace('/[^a-z0-9]+/', '-', Products::plain($name)), '-') ?: 'emprendimiento', 0, 50);
        $taken = array_column($this->db->all("SELECT slug FROM sellers WHERE slug = ? OR slug LIKE ?", [$base, "$base-%"]), 'slug');
        for ($slug = $base, $n = 2; in_array($slug, $taken, true); $n++) {
            $slug = "$base-$n";
        }

        return $slug;
    }
}
