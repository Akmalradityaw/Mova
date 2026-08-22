<?php

namespace Mova\Database;

class QueryBuilder
{
    protected Connection $connection;
    protected string $table;
    protected array $wheres = [];
    protected array $orderBy = [];
    protected ?int $limit = null;
    protected ?int $offset = null;
    protected array $params = [];

    public function __construct(Connection $connection, string $table)
    {
        $this->connection = $connection;
        $this->table = $table;
    }

    public function where(string $column, string $operator, mixed $value): self
    {
        $this->wheres[] = ["`{$column}` {$operator} ?", $value];
        return $this;
    }

    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $this->orderBy[] = "`{$column}` " . strtoupper($direction);
        return $this;
    }

    public function limit(int $limit): self
    {
        $this->limit = $limit;

        return $this;
    }

    public function offset(int $offset): self
    {
        $this->offset = $offset;

        return $this;
    }

    public function count(): int
    {
        $sql = "SELECT COUNT(*) as aggregate FROM `{$this->table}`";
        $params = [];

        if (!empty($this->wheres)) {
            $conditions = [];
            foreach ($this->wheres as $where) {
                $conditions[] = $where[0];
                $params[] = $where[1];
            }
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        $result = $this->connection->fetch($sql, $params);

        return (int) ($result['aggregate'] ?? 0);
    }

    public function paginate(int $perPage = 15, ?int $page = null): \Mova\Pagination\Paginator
    {
        $page = $page ?? (int) ($_GET['page'] ?? 1);
        $page = max(1, $page);

        $total = (clone $this)->count();

        $this->limit($perPage);
        $this->offset(($page - 1) * $perPage);

        $items = $this->get();
        $path = $_SERVER['REQUEST_URI'] ?? '/';

        return new \Mova\Pagination\Paginator($items, $total, $perPage, $page, $path);
    }

    public function get(): array
    {
        $sql = "SELECT * FROM `{$this->table}`";
        $params = [];

        if (!empty($this->wheres)) {
            $conditions = [];
            foreach ($this->wheres as $where) {
                $conditions[] = $where[0];
                $params[] = $where[1];
            }
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        if (!empty($this->orderBy)) {
            $sql .= " ORDER BY " . implode(', ', $this->orderBy);
        }

        if ($this->limit !== null) {
            $sql .= " LIMIT {$this->limit}";
        }

        if ($this->offset !== null) {
            $sql .= " OFFSET {$this->offset}";
        }

        return $this->connection->fetchAll($sql, $params);
    }

    public function first(): ?array
    {
        $this->limit(1);
        $results = $this->get();
        return $results[0] ?? null;
    }

    public function insert(array $data): string
    {
        $columns = array_keys($data);
        $placeholders = array_fill(0, count($data), '?');
        $values = array_values($data);

        $sql = sprintf(
            "INSERT INTO `%s` (`%s`) VALUES (%s)",
            $this->table,
            implode('`, `', $columns),
            implode(', ', $placeholders)
        );

        return $this->connection->insert($sql, $values);
    }

    public function update(array $data): int
    {
        $sets = [];
        $params = [];

        foreach ($data as $column => $value) {
            $sets[] = "`{$column}` = ?";
            $params[] = $value;
        }

        $sql = "UPDATE `{$this->table}` SET " . implode(', ', $sets);
        $conditions = [];

        foreach ($this->wheres as $where) {
            $conditions[] = $where[0];
            $params[] = $where[1];
        }

        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        return $this->connection->execute($sql, $params);
    }

    public function delete(): int
    {
        $sql = "DELETE FROM `{$this->table}`";
        $params = [];
        $conditions = [];

        foreach ($this->wheres as $where) {
            $conditions[] = $where[0];
            $params[] = $where[1];
        }

        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        return $this->connection->execute($sql, $params);
    }
}