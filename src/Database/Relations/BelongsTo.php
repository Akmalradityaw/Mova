<?php

namespace Mova\Database\Relations;

use Mova\Database\Model;

class BelongsTo extends Relation
{
    protected function foreignKey(): string
    {
        return $this->foreignKey ?? $this->conventionalForeignKey($this->related);
    }

    public function getFor(Model $model): ?Model
    {
        $key = $model->{$this->foreignKey()};

        if ($key === null) {
            return null;
        }

        $row = $this->baseQuery()->where($this->localKey, '=', $key)->first();

        return $row === null ? null : ($this->related)::newFromBuilder($row);
    }

    public function eagerLoad(array $parents, string $name): void
    {
        $keys = [];
        foreach ($parents as $parent) {
            $value = $parent->{$this->foreignKey()};
            if ($value !== null) {
                $keys[] = $value;
            }
        }
        $keys = array_values(array_unique($keys));

        $map = [];
        if (!empty($keys)) {
            foreach ($this->baseQuery()->whereIn($this->localKey, $keys)->get() as $row) {
                $map[$row[$this->localKey]] = ($this->related)::newFromBuilder($row);
            }
        }

        foreach ($parents as $parent) {
            $key = $parent->{$this->foreignKey()};
            $parent->setRelation($name, ($key !== null && isset($map[$key])) ? $map[$key] : null);
        }
    }
}
