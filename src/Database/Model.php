<?php

namespace Mova\Database;

class Model
{
    protected string $table = '';
    protected string $primaryKey = 'id';
    protected array $fillable = [];
    protected array $attributes = [];

    public static function query(): QueryBuilder
    {
        return new QueryBuilder(Schema::getConnection(), (new static())->getTable());
    }

    public function getTable(): string
    {
        return $this->table;
    }

    public function all(): array
    {
        return static::query()->get();
    }

    public function find(int|string $id): ?array
    {
        return static::query()->where($this->primaryKey, '=', $id)->first();
    }

    public function findOrFail(int|string $id): array
    {
        $result = $this->find($id);
        if (!$result) {
            throw new \RuntimeException("Record not found in {$this->table} with {$this->primaryKey} = {$id}");
        }
        return $result;
    }

    public function create(array $data): array
    {
        $filtered = array_intersect_key($data, array_flip($this->fillable));
        $id = static::query()->insert($filtered);
        return $this->find($id);
    }

    public function update(int|string $id, array $data): int
    {
        $filtered = array_intersect_key($data, array_flip($this->fillable));
        return static::query()->where($this->primaryKey, '=', $id)->update($filtered);
    }

    public function delete(int|string $id): int
    {
        return static::query()->where($this->primaryKey, '=', $id)->delete();
    }

    // ─── Magic setters for attributes ─────

    public function __set(string $key, mixed $value): void
    {
        $this->attributes[$key] = $value;
    }

    public function __get(string $key): mixed
    {
        return $this->attributes[$key] ?? null;
    }

    // ─── Save ───────────────────────────────

    /**
     * Save model to database.
     */
    public function save(): bool
    {
        $data = $this->attributes;

        if (empty($data)) {
            return false;
        }

        // Filter fillable
        if (!empty($this->fillable)) {
            $data = array_intersect_key($data, array_flip($this->fillable));
        }

        $id = static::query()->insert($data);

        if ($id) {
            $this->attributes[$this->primaryKey] = $id;
            return true;
        }

        return false;
    }

    /**
     * Refresh model from database.
     */
    public function fresh(): ?self
    {
        $id = $this->attributes[$this->primaryKey] ?? null;
        if (!$id) return null;

        $result = $this->find($id);
        if (!$result) return null;

        $this->attributes = $result;
        return $this;
    }

    // ─── Factory ─────────────────────────────

    /**
     * Get factory class for this model.
     */
    public function newFactory(): ?\Mova\Database\Factories\Factory
    {
        $factoryClass = 'Database\\Factories\\' . (new \ReflectionClass($this))->getShortName() . 'Factory';

        if (class_exists($factoryClass)) {
            return new $factoryClass();
        }

        return null;
    }

    /**
     * Static factory accessor.
     */
    public static function factory(): ?\Mova\Database\Factories\Factory
    {
        $model = new static();
        return $model->newFactory();
    }
}