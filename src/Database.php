<?php

declare(strict_types=1);

namespace Market;

use PDO;
use PDOStatement;

/** Única puerta a PostgreSQL. Los valores siempre van aparte de la consulta. */
final class Database
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public static function connect(?string $name = null): self
    {
        $env = fn (string $key, string $default) => getenv($key) ?: $default;
        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',
            $env('DB_HOST', '127.0.0.1'),
            $env('DB_PORT', '5432'),
            $name ?? $env('DB_NAME', 'marketapp'),
            $env('DB_SSLMODE', 'prefer'),
        );
        $pdo = new PDO($dsn, $env('DB_USER', 'postgres'), $env('DB_PASSWORD', ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET search_path TO market; SET timezone TO 'America/Bogota'");

        return new self($pdo);
    }

    /** @param array<int|string, mixed> $params */
    public function run(string $sql, array $params = []): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute(array_map(fn ($v) => is_bool($v) ? ($v ? 'true' : 'false') : $v, $params));

        return $statement;
    }

    public function all(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    public function one(string $sql, array $params = []): ?array
    {
        return $this->run($sql, $params)->fetch() ?: null;
    }

    public function value(string $sql, array $params = []): mixed
    {
        return $this->run($sql, $params)->fetchColumn();
    }

    /** Todo se guarda junto o no se guarda nada. */
    public function transaction(callable $work): mixed
    {
        $this->pdo->beginTransaction();
        try {
            $result = $work();
            $this->pdo->commit();

            return $result;
        } catch (\Throwable $error) {
            $this->pdo->rollBack();
            throw $error;
        }
    }

    public function script(string $sql): void
    {
        $this->pdo->exec($sql);
    }
}
