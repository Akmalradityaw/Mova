<?php

namespace Mova\Database;

class Blueprint
{
    protected string $table;
    protected string $driver;
    protected array $columns = [];
    protected array $indexes = [];

    public function __construct(string $table, string $driver = 'mysql')
    {
        $this->table = $table;
        $this->driver = $driver;
    }

    // ─── Column Types ───────────────────────

    public function id(string $column = 'id'): self
    {
        // SQLite only auto-generates keys for exactly `INTEGER PRIMARY KEY`
        // (a BIGINT PRIMARY KEY accepts NULL instead of auto-incrementing),
        // and PostgreSQL uses BIGSERIAL — so compile per driver.
        $this->columns[] = match ($this->driver) {
            'sqlite' => "`{$column}` INTEGER PRIMARY KEY AUTOINCREMENT",
            'pgsql' => "`{$column}` BIGSERIAL PRIMARY KEY",
            default => "`{$column}` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY",
        };
        return $this;
    }

    public function string(string $column, int $length = 255): self
    {
        $this->columns[] = "`{$column}` VARCHAR({$length}) NOT NULL";
        return $this;
    }

    public function text(string $column): self
    {
        $this->columns[] = "`{$column}` TEXT NOT NULL";
        return $this;
    }

    public function integer(string $column): self
    {
        $this->columns[] = "`{$column}` INT NOT NULL";
        return $this;
    }

    public function bigInteger(string $column): self
    {
        $this->columns[] = "`{$column}` BIGINT NOT NULL";
        return $this;
    }

    public function boolean(string $column): self
    {
        $this->columns[] = "`{$column}` TINYINT(1) NOT NULL DEFAULT 0";
        return $this;
    }

    public function datetime(string $column): self
    {
        $this->columns[] = "`{$column}` DATETIME NOT NULL";
        return $this;
    }

    public function date(string $column): self
    {
        $this->columns[] = "`{$column}` DATE NOT NULL";
        return $this;
    }

    public function decimal(string $column, int $precision = 8, int $scale = 2): self
    {
        $this->columns[] = "`{$column}` DECIMAL({$precision}, {$scale}) NOT NULL";
        return $this;
    }

    public function timestamps(): self
    {
        $this->columns[] = "`created_at` DATETIME NULL";
        $this->columns[] = "`updated_at` DATETIME NULL";
        return $this;
    }

    // ─── Modifiers ──────────────────────────

    public function nullable(): self
    {
        if (!empty($this->columns)) {
            $lastIndex = count($this->columns) - 1;
            $this->columns[$lastIndex] = str_replace('NOT NULL', 'NULL', $this->columns[$lastIndex]);
        }
        return $this;
    }

    public function unique(): self
    {
        if (!empty($this->columns)) {
            preg_match('/`([^`]+)`/', end($this->columns), $matches);
            if (isset($matches[1])) {
                // `UNIQUE KEY name (...)` is MySQL-only; SQLite/PostgreSQL use `UNIQUE (...)`.
                $this->indexes[] = $this->driver === 'mysql'
                    ? "UNIQUE KEY `{$matches[1]}_unique` (`{$matches[1]}`)"
                    : "UNIQUE (`{$matches[1]}`)";
            }
        }
        return $this;
    }

    // ─── Build SQL ──────────────────────────

    public function toSql(): string
    {
        $parts = array_merge($this->columns, $this->indexes);
        $columnsSql = implode(",\n    ", $parts);

        return "CREATE TABLE `{$this->table}` (\n    {$columnsSql}\n)";
    }
}