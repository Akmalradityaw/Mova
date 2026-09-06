<?php

namespace Mova\Database\Relations;

use Mova\Database\Connection;
use Mova\Database\Model;
use Mova\Database\QueryBuilder;

abstract class Relation
{
    public function __construct(
        protected Connection $connection,
        protected Model $parent,
        protected string $related,
        protected ?string $foreignKey = null,
        protected string $localKey = 'id',
    ) {
    }

    /**
     * Point the relation at another connection (used by eager loading
     * so related rows are read from the same connection/transaction
     * as the parent query).
     */
    public function setConnection(Connection $connection): static
    {
        $this->connection = $connection;

        return $this;
    }

    protected function relatedTable(): string
    {
        return (new $this->related())->getTable();
    }

    protected function baseQuery(): QueryBuilder
    {
        return new QueryBuilder($this->connection, $this->relatedTable());
    }

    protected function classBasename(string $class): string
    {
        $pos = strrpos($class, '\\');

        return $pos === false ? $class : substr($class, $pos + 1);
    }

    /**
     * Foreign key conventional name, e.g. RelAuthor → rel_author_id.
     */
    protected function conventionalForeignKey(string $class): string
    {
        $snake = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $this->classBasename($class)));

        return $snake . '_id';
    }

    /**
     * Lazy-load the relation for a single model.
     */
    abstract public function getFor(Model $model): mixed;

    /**
     * Eager-load the relation for many models in a single query.
     */
    abstract public function eagerLoad(array $parents, string $name): void;
}
