<?php

declare(strict_types=1);

namespace Market;

final class Request
{
    /** @param array<string, string> $params valores de la ruta, como el id de /pedidos/{id} */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        private readonly array $query = [],
        private readonly array $post = [],
        private readonly array $files = [],
        public readonly bool $partial = false,
        private readonly ?string $referer = null,
        public array $params = [],
    ) {
    }

    public static function fromGlobals(): self
    {
        return new self(
            $_SERVER['REQUEST_METHOD'],
            rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/'),
            $_GET,
            $_POST,
            $_FILES,
            ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch',
            $_SERVER['HTTP_REFERER'] ?? null,
        );
    }

    public function query(string $key): string
    {
        return self::text($this->query[$key] ?? '');
    }

    /** Texto sin espacios sobrantes. */
    public function input(string $key): string
    {
        return self::text($this->post[$key] ?? '');
    }

    /** Las contraseñas no se recortan: un espacio también cuenta. */
    public function secret(string $key): string
    {
        return is_string($this->post[$key] ?? null) ? $this->post[$key] : '';
    }

    public function int(string $key): int
    {
        return (int) filter_var($this->post[$key] ?? 0, FILTER_VALIDATE_INT);
    }

    public function id(): int
    {
        return (int) ($this->params['id'] ?? 0);
    }

    public function file(string $key): ?array
    {
        $file = $this->files[$key] ?? null;

        return is_array($file) && ($file['error'] ?? null) !== UPLOAD_ERR_NO_FILE ? $file : null;
    }

    /** La página desde la que se envió el formulario. */
    public function back(): string
    {
        $url = parse_url($this->referer ?? '') ?: [];

        return safe_path(($url['path'] ?? '/') . (isset($url['query']) ? "?{$url['query']}" : ''));
    }

    private static function text(mixed $value): string
    {
        return is_string($value) && mb_check_encoding($value) ? trim(str_replace("\0", '', $value)) : '';
    }
}
