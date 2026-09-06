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
    protected ?string $modelClass = null;
    protected array $with = [];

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

    public function whereIn(string $column, array $values): self
    {
        if (empty($values)) {
            $this->wheres[] = ['1 = 0', []];
            return $this;
        }

        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $this->wheres[] = ["`{$column}` IN ({$placeholders})", array_values($values)];
        return $this;
    }

    /**
     * Hydrate results into models of the given class.
     */
    public function setModel(?string $class): self
    {
        $this->modelClass = $class;
        return $this;
    }

    /**
     * Relations to eager-load when hydrating models.
     */
    public function with(string|array $relations): self
    {
        $this->with = array_merge($this->with, (array) $relations);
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

    /**
     * Flatten where bindings (a where may bind one value or a list).
     */
    protected function whereParams(): array
    {
        $params = [];
        foreach ($this->wheres as $where) {
            foreach ((array) $where[1] as $value) {
                $params[] = $value;
            }
        }

        return $params;
    }

    protected function whereClause(): string
    {
        if (empty($this->wheres)) {
            return '';
        }

        $conditions = array_map(fn ($where) => $where[0], $this->wheres);

        return ' WHERE ' . implode(' AND ', $conditions);
    }

    public function count(): int
    {
        $sql = "SELECT COUNT(*) as aggregate FROM `{$this->table}`" . $this->whereClause();

        $result = $this->connection->fetch($sql, $this->whereParams());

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
        $sql = "SELECT * FROM `{$this->table}`" . $this->whereClause();

        if (!empty($this->orderBy)) {
            $sql .= " ORDER BY " . implode(', ', $this->orderBy);
        }

        if ($this->limit !== null) {
            $sql .= " LIMIT {$this->limit}";
        }

        if ($this->offset !== null) {
            $sql .= " OFFSET {$this->offset}";
        }

        $rows = $this->connection->fetchAll($sql, $this->whereParams());

        if ($this->modelClass === null) {
            return $rows;
        }

        $models = [];
        foreach ($rows as $row) {
            $models[] = ($this->modelClass)::newFromBuilder($row);
        }
        $this->eagerLoadRelations($models);

        return $models;
    }

    public function first(): mixed
    {
        $this->limit(1);
        $results = $this->get();
        return $results[0] ?? null;
    }

    /**
     * Load requested relations for hydrated models, one query per relation.
     */
    protected function eagerLoadRelations(array $models): void
    {
        if (empty($models) || empty($this->with) || $this->modelClass === null) {
            return;
        }

        $sample = $models[0];

        foreach ($this->with as $name) {
            if (!method_exists($sample, $name)) {
                throw new \RuntimeException("Relation [{$name}] is not defined on [{$this->modelClass}].");
            }

            $relation = $sample->$name();

            if (!$relation instanceof \Mova\Database\Relations\Relation) {
                throw new \LogicException("Relation method [{$name}] must return a Relation instance.");
            }

            $relation->setConnection($this->connection)->eagerLoad($models, $name);
        }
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

        $sql = "UPDATE `{$this->table}` SET " . implode(', ', $sets) . $this->whereClause();

        return $this->connection->execute($sql, array_merge($params, $this->whereParams()));
    }

    public function delete(): int
    {
        $sql = "DELETE FROM `{$this->table}`" . $this->whereClause();

        return $this->connection->execute($sql, $this->whereParams());
    }
}