<?php

namespace Mova\Database;

use Mova\Database\Relations\BelongsTo;
use Mova\Database\Relations\HasMany;
use Mova\Database\Relations\Relation;

class Model
{
    protected string $table = '';
    protected string $primaryKey = 'id';
    protected array $fillable = [];
    protected array $attributes = [];
    protected array $relations = [];

    public static function query(): QueryBuilder
    {
        return new QueryBuilder(Schema::getConnection(), (new static())->getTable());
    }

    /**
     * Start a query that hydrates models and eager-loads relations.
     */
    public static function with(string|array $relations): QueryBuilder
    {
        return static::query()->setModel(static::class)->with($relations);
    }

    /**
     * Hydrate a model instance from a database row.
     */
    public static function newFromBuilder(array $attributes): static
    {
        $model = new static();
        foreach ($attributes as $key => $value) {
            $model->{$key} = $value;
        }

        return $model;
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
        if (array_key_exists($key, $this->attributes)) {
            return $this->attributes[$key];
        }

        if (array_key_exists($key, $this->relations)) {
            return $this->relations[$key];
        }

        // Lazy-load relation methods, e.g. $book->author.
        if (method_exists($this, $key)) {
            $relation = $this->$key();

            if (!$relation instanceof Relation) {
                throw new \LogicException(
                    "Method [{$key}] must return a Relation instance to be used as a dynamic property."
                );
            }

            return $this->relations[$key] = $relation->getFor($this);
        }

        return null;
    }

    public function __isset(string $key): bool
    {
        return array_key_exists($key, $this->attributes)
            || array_key_exists($key, $this->relations);
    }

    // ─── Relations ──────────────────────────

    public function setRelation(string $name, mixed $value): static
    {
        $this->relations[$name] = $value;

        return $this;
    }

    public function getRelation(string $name, mixed $default = null): mixed
    {
        return $this->relations[$name] ?? $default;
    }

    public function getRelations(): array
    {
        return $this->relations;
    }

    public function belongsTo(string $related, ?string $foreignKey = null, string $ownerKey = 'id'): BelongsTo
    {
        return new BelongsTo(Schema::getConnection(), $this, $related, $foreignKey, $ownerKey);
    }

    public function hasMany(string $related, ?string $foreignKey = null, string $localKey = 'id'): HasMany
    {
        return new HasMany(Schema::getConnection(), $this, $related, $foreignKey, $localKey);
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