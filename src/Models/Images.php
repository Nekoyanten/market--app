<?php

declare(strict_types=1);

namespace Market\Models;

use Market\Database;
use Market\Picture;

/** Fotos de productos y de emprendimientos. Se guardan en PostgreSQL, así el servidor no necesita una carpeta con permisos de escritura. */
final class Images
{
    public function __construct(private readonly Database $db)
    {
    }

    /** Guarda la imagen ya limpia y devuelve su dirección pública. */
    public function store(int $ownerId, string $path, int $width, int $height): string
    {
        $content = Picture::redraw($path, $width, $height);
        $key = bin2hex(random_bytes(16));
        $this->db->run(
            "INSERT INTO images (key, owner_id, type, content) VALUES (?, ?, 'image/webp', decode(?, 'base64'))",
            [$key, $ownerId, base64_encode($content)],
        );

        return "/imagen/$key";
    }

    /** Borra una imagen subida cuando se reemplaza. Las de muestra, en public/img, no se tocan. */
    public function forget(?string $url): void
    {
        if ($url !== null && preg_match('~^/imagen/([a-f0-9]{32})$~D', $url, $m)) {
            $this->db->run('DELETE FROM images WHERE key = ?', [$m[1]]);
        }
    }

    /** @return ?array{type: string, content: string} */
    public function find(string $key): ?array
    {
        $image = $this->db->one("SELECT type, encode(content, 'base64') AS content FROM images WHERE key = ?", [$key]);

        return $image ? ['type' => $image['type'], 'content' => base64_decode($image['content'])] : null;
    }
}
