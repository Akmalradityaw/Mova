<?php

namespace Mova\Database;

use PDO;
use PDOException;

class Connection
{
    protected PDO $pdo;
    protected string $driver;
    protected array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
        $this->driver = $config['driver'] ?? 'mysql';
        $this->connect();
    }

    protected function connect(): void
    {
        try {
            $this->pdo = match ($this->driver) {
                'mysql' => new PDO(
                    "mysql:host={$this->config['host']};port={$this->config['port']};dbname={$this->config['database']};charset={$this->config['charset']}",
                    $this->config['username'],
                    $this->config['password'],
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    ]
                ),
                'pgsql' => new PDO(
                    "pgsql:host={$this->config['host']};port={$this->config['port']};dbname={$this->config['database']}",
                    $this->config['username'],
                    $this->config['password'],
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    ]
                ),
                'sqlite' => new PDO(
                    "sqlite:{$this->config['database']}",
                    null,
                    null,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    ]
                ),
                default => throw new \InvalidArgumentException("Driver [{$this->driver}] is not supported."),
            };
        } catch (PDOException $e) {
            throw new ConnectionException($this->driver, $e->getMessage(), 0, $e);
        }
    }

    public function getPdo(): PDO
    {
        return $this->pdo;
    }

    public function getDriver(): string
    {
        return $this->driver;
    }

    public function statement(string $query, array $params = []): \PDOStatement
    {
        $stmt = $this->pdo->prepare($query);
        $stmt->execute($params);
        return $stmt;
    }

    public function execute(string $query, array $params = []): int
    {
        $stmt = $this->statement($query, $params);
        return $stmt->rowCount();
    }

    /**
     * Run queries atomically. Accepts an associative map
     * ["SQL" => [params]] and/or a list of ["SQL", [params]] pairs —
     * the list format allows running the same statement multiple times,
     * which a keyed map cannot express (duplicate keys collapse).
     */
    public function transaction(array $queries): bool
    {
        $this->pdo->beginTransaction();
        try {
            foreach ($queries as $query => $params) {
                if (is_int($query)) {
                    if (is_array($params)) {
                        [$query, $params] = [$params[0], $params[1] ?? []];
                    } else {
                        $query = (string) $params;
                        $params = [];
                    }
                }
                $this->statement($query, (array) $params);
            }
            $this->pdo->commit();
            return true;
        } catch (\Throwable) {
            $this->pdo->rollBack();
            return false;
        }
    }

    public function fetch(string $query, array $params = []): ?array
    {
        $stmt = $this->statement($query, $params);
        return $stmt->fetch() ?: null;
    }

    public function fetchAll(string $query, array $params = []): array
    {
        $stmt = $this->statement($query, $params);
        return $stmt->fetchAll();
    }

    public function insert(string $query, array $params = []): string
    {
        $this->statement($query, $params);
        return $this->pdo->lastInsertId();
    }
}