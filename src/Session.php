<?php

declare(strict_types=1);

namespace Market;

/** Los datos de quien navega. En las pruebas vive en memoria; en la web, en la sesión de PHP. */
class Session
{
    protected array $data = [];

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function pull(string $key): mixed
    {
        $value = $this->get($key);
        unset($this->data[$key]);

        return $value;
    }

    /** Cambia el identificador al entrar y al salir, para que nadie reutilice uno anterior. */
    public function renew(): void
    {
    }

    public function clear(): void
    {
        $this->data = [];
        $this->renew();
    }

    public function token(): string
    {
        return $this->data['csrf'] ??= bin2hex(random_bytes(32));
    }
}
