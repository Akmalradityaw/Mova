<?php

namespace Mova\Database;

class Blueprint
{
    protected string $table;
    protected array $columns = [];
    protected array $indexes = [];

    public function __construct(string $table)
    {
        $this->table = $table;
    }

    // ─── Column Types ───────────────────────

    public function id(string $column = 'id'): self
    {
        $this->columns[] = "`{$column}` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY";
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
                $this->indexes[] = "UNIQUE KEY `{$matches[1]}_unique` (`{$matches[1]}`)";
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