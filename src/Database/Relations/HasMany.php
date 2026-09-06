<?php

namespace Mova\Database\Relations;

use Mova\Database\Model;

class HasMany extends Relation
{
    protected function foreignKey(): string
    {
        return $this->foreignKey ?? $this->conventionalForeignKey(get_class($this->parent));
    }

    public function getFor(Model $model): array
    {
        $key = $model->{$this->localKey};

        if ($key === null) {
            return [];
        }

        $rows = $this->baseQuery()->where($this->foreignKey(), '=', $key)->get();

        return array_map(fn (array $row) => ($this->related)::newFromBuilder($row), $rows);
    }

    public function eagerLoad(array $parents, string $name): void
    {
        $keys = [];
        foreach ($parents as $parent) {
            $value = $parent->{$this->localKey};
            if ($value !== null) {
                $keys[] = $value;
            }
        }
        $keys = array_values(array_unique($keys));

        $grouped = [];
        if (!empty($keys)) {
            foreach ($this->baseQuery()->whereIn($this->foreignKey(), $keys)->get() as $row) {
                $grouped[$row[$this->foreignKey()]][] = ($this->related)::newFromBuilder($row);
            }
        }

        foreach ($parents as $parent) {
            $parent->setRelation($name, $grouped[$parent->{$this->localKey}] ?? []);
        }
    }
}
