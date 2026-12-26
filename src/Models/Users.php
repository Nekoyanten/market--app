<?php

declare(strict_types=1);

namespace Market\Models;

use Market\Database;
use Market\Picture;
use Market\Rejected;
use PDOException;

final class Users
{
    private const MAX_ATTEMPTS = 5; // cada 15 minutos
    // Se compara contra esta clave cuando el correo no existe, para tardar lo mismo que con uno real
    private const DUMMY_HASH = '$2y$10$H1wpZqqOfLg3nfPgH14nve4Jl/Zw3QRAY.kEMrTVgyqEeGvB97f2i';

    public function __construct(private readonly Database $db)
    {
    }

    public function find(int $id): ?array
    {
        return $this->db->one('SELECT * FROM users WHERE id = ? AND deleted_at IS NULL', [$id]);
    }

    /** Devuelve la cuenta si el correo y la contraseña coinciden. */
    public function authenticate(string $email, string $password): ?array
    {
        $email = mb_strtolower($email);
        $this->db->run("DELETE FROM login_attempts WHERE attempted_at < now() - interval '15 minutes'");
        if ($this->db->value('SELECT count(*) FROM login_attempts WHERE email = ?', [$email]) >= self::MAX_ATTEMPTS) {
            throw new Rejected('Demasiados intentos. Espera 15 minutos.');
        }
        // Se anota antes de comprobar: así no sirve enviar muchos intentos a la vez
        $this->db->run('INSERT INTO login_attempts (email) VALUES (?)', [$email]);
        $user = $this->db->one('SELECT * FROM users WHERE lower(email) = ? AND deleted_at IS NULL', [$email]);
        if (!password_verify($password, $user['password'] ?? self::DUMMY_HASH) || !$user || !$user['status']) {
            return null;
        }
        $this->db->run('DELETE FROM login_attempts WHERE email = ?', [$email]);
        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            $this->setPassword($user['id'], $password);
        }

        return $this->find($user['id']);
    }

    /** @param array<string, ?string> $data */
    public function create(array $data, string $password, string $role = 'customer'): array
    {
        return $this->unique(fn () => $this->db->one(
            'INSERT INTO users (firstname, lastname, email, mobile_number, password, role) VALUES (?, ?, ?, ?, ?, ?) RETURNING *',
            [$data['firstname'], $data['lastname'], mb_strtolower($data['email']), $data['mobile_number'], password_hash($password, PASSWORD_DEFAULT), $role],
        ));
    }

    public function update(int $id, array $data): void
    {
        $this->unique(fn () => $this->db->run(
            'UPDATE users SET firstname = ?, lastname = ?, email = ?, mobile_number = ?, ide_number = ?, address = ?, updated_at = now()
             WHERE id = ? AND deleted_at IS NULL',
            [$data['firstname'], $data['lastname'], mb_strtolower($data['email']), $data['mobile_number'], $data['ide_number'] ?: null, $data['address'] ?: null, $id],
        ));
    }

    public function setStatus(int $id, bool $active): void
    {
        $this->db->run('UPDATE users SET status = ?, updated_at = now() WHERE id = ?', [$active, $id]);
    }

    public function setPassword(int $id, string $password): void
    {
        $this->db->run('UPDATE users SET password = ?, updated_at = now() WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    /** Conserva la fila para no perder los pedidos, pero borra los datos personales. */
    public function delete(int $id): void
    {
        $this->db->transaction(function () use ($id): void {
            $this->db->run(
                "UPDATE users SET deleted_at = now(), status = FALSE, firstname = 'Cuenta', lastname = 'borrada', email = 'borrada-' || id,
                 mobile_number = '', ide_number = NULL, address = NULL, password = '', url_photo = DEFAULT WHERE id = ?",
                [$id],
            );
            $this->db->run("UPDATE orders SET address = '', mobile = '' WHERE user_id = ?", [$id]);
            foreach (['user_photos', 'cart_items', 'favorites'] as $table) {
                $this->db->run("DELETE FROM $table WHERE user_id = ?", [$id]);
            }
        });
    }

    public function search(string $text): array
    {
        return $this->db->all(
            "SELECT * FROM users WHERE deleted_at IS NULL AND (firstname || ' ' || lastname || ' ' || email) ILIKE ? ORDER BY id LIMIT 200",
            ['%' . addcslashes($text, '%_\\') . '%'],
        );
    }

    /** Cambia cuando cambia la contraseña: así se cierran las otras sesiones abiertas. */
    public function fingerprint(array $user): string
    {
        return hash('sha256', $user['password']);
    }

    public function setPhoto(int $id, string $path): void
    {
        $content = Picture::redraw($path, 256, 256, 'jpeg');
        $key = bin2hex(random_bytes(16));
        $this->db->transaction(function () use ($id, $key, $content): void {
            $this->db->run(
                "INSERT INTO user_photos (user_id, key, content) VALUES (?, ?, decode(?, 'base64'))
                 ON CONFLICT (user_id) DO UPDATE SET key = excluded.key, content = excluded.content",
                [$id, $key, base64_encode($content)],
            );
            $this->db->run('UPDATE users SET url_photo = ? WHERE id = ?', ["/foto/$key", $id]);
        });
    }

    public function photo(string $key): ?array
    {
        return $this->db->one("SELECT user_id, encode(content, 'base64') AS content FROM user_photos WHERE key = ?", [$key]);
    }

    private function unique(callable $save): mixed
    {
        try {
            return $save();
        } catch (PDOException $error) {
            if ($error->getCode() === '23505') {
                throw new Rejected(str_contains($error->getMessage(), 'users_ide') ? 'Esa identificación ya está registrada.' : 'Ya hay una cuenta con ese correo.');
            }
            throw $error;
        }
    }
}
