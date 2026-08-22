<?php

namespace Mova\Database\Factories;

use Mova\Database\Model;

abstract class Factory
{
    protected string $model;
    protected int $count = 1;
    protected array $states = [];

    /**
     * Define default attributes.
     */
    abstract public function definition(): array;

    /**
     * Create model instance from factory.
     */
    public function make(array $attributes = []): Model
    {
        $data = $this->applyStates($this->definition());
        $data = array_merge($data, $attributes);

        $modelClass = $this->model;
        $model = new $modelClass();

        foreach ($data as $key => $value) {
            $model->{$key} = is_callable($value) ? $value() : $value;
        }

        return $model;
    }

    /**
     * Create & save model.
     */
    public function create(array $attributes = []): Model
    {
        $model = $this->make($attributes);
        $model->save();
        return $model;
    }

    /**
     * Set factory count.
     */
    public function count(int $count): self
    {
        $this->count = $count;
        return $this;
    }

    /**
     * Create many instances (without save).
     */
    public function makeMany(?int $count = null): array
    {
        $count = $count ?? $this->count;
        $models = [];

        for ($i = 0; $i < $count; $i++) {
            $models[] = $this->make();
        }

        return $models;
    }

    /**
     * Create many instances (with save).
     */
    public function createMany(?int $count = null): array
    {
        $count = $count ?? $this->count;
        $models = [];

        for ($i = 0; $i < $count; $i++) {
            $models[] = $this->create();
        }

        return $models;
    }

    /**
     * Add state.
     */
    public function state(callable $state): self
    {
        $this->states[] = $state;
        return $this;
    }

    /**
     * Apply states to definition.
     */
    protected function applyStates(array $data): array
    {
        foreach ($this->states as $state) {
            $data = array_merge($data, $state($data));
        }
        return $data;
    }
}